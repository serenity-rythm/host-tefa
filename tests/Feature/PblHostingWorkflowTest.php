<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Jobs\ProvisionProjectJob;
use App\Jobs\RedeployProjectJob;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use App\Services\MidtransSnapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PblHostingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_type_is_derived_from_student_email_domain(): void
    {
        config(['hosting.mahasiswa_email_domains' => ['politala.ac.id', 'student.politala.ac.id']]);

        $this->assertSame('mahasiswa', User::accountTypeForEmail('member@student.politala.ac.id'));
        $this->assertSame('umum', User::accountTypeForEmail('member@gmail.com'));
    }

    public function test_general_user_checkout_uses_stored_plan_price_and_webhook_is_idempotent(): void
    {
        Storage::fake('local');
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-test-token'], 201),
        ]);
        config([
            'midtrans.server_key' => 'sandbox-server-key',
            'midtrans.client_key' => 'sandbox-client-key',
            'midtrans.enabled_methods' => ['qris', 'bca_va'],
        ]);
        $general = User::factory()->create([
            'role' => 'user',
            'account_type' => 'umum',
        ]);
        $plan = Plan::create([
            'type' => 'shared',
            'name' => 'Hosting Umum',
            'disk_gb' => 10,
            'price_monthly' => 125000,
            'websites_count' => 1,
            'databases_count' => 1,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => true,
            'allowed_stacks' => ['static', 'php', 'laravel'],
            'allowed_php_versions' => ['81', '82', '83'],
            'allow_database' => true,
            'max_databases' => 1,
        ]);

        $payload = [
            'group_name' => 'Kelompok Umum',
            'project_title' => 'Website Umum',
            'subdomain' => 'umum-test',
            'stack' => ProjectStack::PhpNative->value,
            'php_version' => '83',
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/umum-test.git',
            'git_branch' => 'main',
            'price' => 1,
        ];

        $this->actingAs($general)
            ->post(route('projects.store'), $payload)
            ->assertSessionHasErrors(['plan_id', 'project_name']);

        $this->actingAs($general)
            ->get(route('projects.create', ['plan' => $plan->id]))
            ->assertOk()
            ->assertSee('Nama Proyek')
            ->assertDontSee('Identitas Kelompok')
            ->assertDontSee('Anggota Kelompok')
            ->assertDontSee('Judul Proyek PBL');

        $response = $this->actingAs($general)
            ->post(route('projects.store'), [
                'group_name' => 'Kelompok Umum',
                'project_title' => 'Website Umum',
                'project_name' => 'Website Umum',
                'subdomain' => 'umum-test',
                'stack' => ProjectStack::PhpNative->value,
                'php_version' => '83',
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/umum-test.git',
                'git_branch' => 'main',
                'plan_id' => $plan->id,
            ]);

        $project = Project::where('subdomain', 'umum-test')->firstOrFail();
        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectStatus::PendingPayment, $project->status);
        $this->assertSame('menunggu_pembayaran', $project->payment_status);
        $this->assertSame(125000, $project->price);
        $this->assertSame('Website Umum', $project->project_name);
        $this->assertNull($project->group_name);
        $this->assertNull($project->team_members);
        $this->assertNull($project->project_title);
        $response->assertSessionHas('snap_token', 'snap-test-token');
        $order = Order::where('project_id', $project->id)->firstOrFail();
        $this->assertSame(125000, $order->amount);
        $this->assertSame('pending', $order->status);
        $this->assertTrue($order->expires_at->isFuture());

        Http::assertSent(fn ($request) => $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['transaction_details']['gross_amount'] === 125000
            && is_int($request['transaction_details']['gross_amount'])
            && $request['transaction_details']['gross_amount'] === array_sum(array_map(
                fn ($item) => $item['price'] * $item['quantity'],
                $request['item_details']
            ))
            && $request['enabled_payments'] === ['qris', 'bca_va']);

        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Perorangan')
            ->assertSee('Umum')
            ->assertSee('Website Umum');
        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Perorangan')
            ->assertSee('Umum');
        $this->actingAs($admin)->post(route('admin.projects.approve', $project))
            ->assertSessionHas('error');
        $this->assertSame(ProjectStatus::PendingPayment, $project->fresh()->status);
        Queue::assertNothingPushed();

        $notification = [
            'order_id' => $order->gateway_order_id,
            'status_code' => '200',
            'gross_amount' => '125000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-123',
            'payment_type' => 'qris',
        ];
        $notification['signature_key'] = hash('sha512', $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-server-key');

        $invalidSignature = [...$notification, 'signature_key' => str_repeat('0', 128)];
        $this->postJson(route('payments.midtrans.notification'), $invalidSignature)->assertForbidden();
        $this->postJson(route('payments.midtrans.notification'), $notification)->assertOk();

        $project->refresh();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertSame('lunas', $project->payment_status);

        $this->actingAs($general)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Website Umum')
            ->assertSee('Hosting Umum')
            ->assertSee('Lunas')
            ->assertDontSee('Kelompok Umum');
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'transaction_id' => 'midtrans-transaction-123',
            'payment_type' => 'qris',
            'status' => 'paid',
        ]);

        $this->postJson(route('payments.midtrans.notification'), $notification)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);

        $pending = [...$notification, 'transaction_status' => 'pending'];
        $pending['signature_key'] = hash('sha512', $pending['order_id'].$pending['status_code'].$pending['gross_amount'].'sandbox-server-key');
        $this->postJson(route('payments.midtrans.notification'), $pending)->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(ProjectStatus::PendingApproval, $project->fresh()->status);

        $this->actingAs($admin)->post(route('admin.projects.approve', $project))
            ->assertRedirect(route('admin.projects.show', $project));
        $this->assertSame(ProjectStatus::Queued, $project->fresh()->status);
        Queue::assertPushed(ProvisionProjectJob::class);
    }

    public function test_failed_snap_attempt_logs_safe_response_details_and_retry_uses_new_order_id(): void
    {
        $serverKey = 'secret-server-key';
        Http::fakeSequence('https://app.sandbox.midtrans.com/snap/v1/transactions')
            ->push(['error_messages' => ['Invalid key '.$serverKey]], 401)
            ->push(['token' => 'snap-retry-token'], 201);
        config([
            'midtrans.server_key' => $serverKey,
            'midtrans.client_key' => 'sandbox-client-key',
        ]);
        Log::spy();

        $user = User::factory()->create(['role' => 'user', 'account_type' => 'umum']);
        $plan = Plan::create([
            'type' => 'shared',
            'name' => 'Paket Tes',
            'disk_gb' => 5,
            'price_monthly' => 45000,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => true,
        ]);
        $project = Project::create([
            'user_id' => $user->id,
            'project_name' => 'Proyek Tes',
            'subdomain' => 'retry-test',
            'stack' => ProjectStack::PhpNative,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/retry-test.git',
            'account_type' => 'umum',
            'plan_id' => $plan->id,
            'price' => 45000,
            'payment_status' => 'menunggu_pembayaran',
            'status' => ProjectStatus::PendingPayment,
        ]);

        try {
            app(MidtransSnapService::class)->checkout($project, $user);
            $this->fail('The failed Midtrans response should not return a checkout token.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Midtrans gagal membuat sesi pembayaran. Periksa konfigurasi dan coba lagi.', $exception->getMessage());
        }

        Log::shouldHaveReceived('error')->once()->withArgs(function ($message, $context) use ($serverKey): bool {
            return $message === 'Midtrans Snap token request failed.'
                && str_contains($context['exception_message'], '401')
                && str_contains($context['response_body'], 'Invalid key [REDACTED]')
                && ! str_contains($context['exception_message'], $serverKey)
                && ! str_contains($context['response_body'], $serverKey);
        });

        $checkout = app(MidtransSnapService::class)->checkout($project, $user);
        $requests = Http::recorded()->map(fn ($pair) => $pair[0])->values();

        $this->assertSame('snap-retry-token', $checkout['token']);
        $this->assertCount(2, $requests);
        $this->assertNotSame(
            $requests[0]['transaction_details']['order_id'],
            $requests[1]['transaction_details']['order_id']
        );
        foreach ($requests as $request) {
            $grossAmount = $request['transaction_details']['gross_amount'];
            $itemTotal = array_sum(array_map(
                fn ($item) => $item['price'] * $item['quantity'],
                $request['item_details']
            ));

            $this->assertIsInt($grossAmount);
            $this->assertSame($itemTotal, $grossAmount);
        }
    }

    public function test_hidden_plan_is_not_selectable_and_student_cannot_send_plan(): void
    {
        Storage::fake('local');
        $hidden = Plan::create([
            'type' => 'shared',
            'name' => 'Tersembunyi',
            'disk_gb' => 5,
            'price_monthly' => 50000,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => false,
            'allowed_stacks' => ['static', 'php'],
            'allowed_php_versions' => ['82', '83'],
        ]);
        $general = User::factory()->create(['role' => 'user', 'account_type' => 'umum']);

        $this->actingAs($general)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertDontSee('Tersembunyi');

        $payload = [
            'group_name' => 'Kelompok',
            'project_title' => 'Proyek Umum',
            'project_name' => 'Proyek Umum',
            'subdomain' => 'umum-hidden',
            'stack' => ProjectStack::PhpNative->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/hidden.git',
            'plan_id' => $hidden->id,
        ];
        $this->actingAs($general)
            ->post(route('projects.store'), $payload)
            ->assertSessionHasErrors('plan_id');

        $student = User::factory()->create(['role' => 'student', 'account_type' => 'mahasiswa']);
        $this->actingAs($student)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('Judul Proyek PBL')
            ->assertSee('Identitas Kelompok')
            ->assertSee('Anggota Kelompok');

        $missingMembers = [...$payload, 'subdomain' => 'student-no-members'];
        unset($missingMembers['plan_id']);
        $this->actingAs($student)
            ->post(route('projects.store'), $missingMembers)
            ->assertSessionHasErrors('team_members');

        $this->actingAs($student)
            ->post(route('projects.store'), [
                ...$payload,
                'team_members' => 'Andi (230101)',
                'subdomain' => 'student-no-plan',
            ])
            ->assertSessionHasErrors('plan_id');
    }

    public function test_midtrans_notifications_map_terminal_states_and_expire_unpaid_orders(): void
    {
        config(['midtrans.server_key' => 'sandbox-server-key']);
        $user = User::factory()->create(['role' => 'user', 'account_type' => 'umum']);
        $plan = Plan::create([
            'type' => 'shared',
            'name' => 'Paket Tes',
            'disk_gb' => 5,
            'price_monthly' => 45000,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => true,
        ]);

        foreach ([
            'pending' => 'pending',
            'deny' => 'failed',
            'expire' => 'expired',
            'cancel' => 'failed',
        ] as $transactionStatus => $expectedStatus) {
            $project = Project::create([
                'user_id' => $user->id,
                'group_name' => 'Kelompok Tes',
                'project_title' => 'Proyek '.$transactionStatus,
                'subdomain' => 'test-'.$transactionStatus,
                'stack' => ProjectStack::StaticHtml,
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/project.git',
                'account_type' => 'umum',
                'plan_id' => $plan->id,
                'price' => 45000,
                'payment_status' => 'menunggu_pembayaran',
                'status' => ProjectStatus::PendingPayment,
            ]);
            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'cycle_months' => 1,
                'label' => $project->subdomain,
                'status' => 'pending',
                'project_id' => $project->id,
                'gateway_order_id' => 'TEFA-'.$transactionStatus,
                'amount' => 45000,
                'expires_at' => now()->addDay(),
            ]);
            $order->payments()->create([
                'user_id' => $user->id,
                'amount' => 45000,
                'status' => 'pending',
            ]);
            $notification = [
                'order_id' => $order->gateway_order_id,
                'status_code' => '200',
                'gross_amount' => '45000.00',
                'transaction_status' => $transactionStatus,
                'transaction_id' => 'tx-'.$transactionStatus,
                'payment_type' => 'bca_va',
            ];
            $notification['signature_key'] = hash('sha512', $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-server-key');

            $this->postJson(route('payments.midtrans.notification'), $notification)->assertOk();
            $this->assertSame($expectedStatus, $order->fresh()->status);
            $this->assertSame($expectedStatus === 'pending' ? 'menunggu_pembayaran' : $expectedStatus, $project->fresh()->payment_status);
        }

        $pendingOrder = Order::where('gateway_order_id', 'TEFA-pending')->firstOrFail();
        $pendingOrder->update(['expires_at' => now()->subMinute()]);

        $this->artisan('payments:expire-pending')->assertExitCode(0);

        $this->assertSame('expired', $pendingOrder->fresh()->status);
        $this->assertSame('expired', $pendingOrder->project->fresh()->payment_status);
    }

    public function test_student_submission_saves_as_pending_approval_without_dispatching_job(): void
    {
        Queue::fake();
        Storage::fake('local');

        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 1 - TI 3A',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Sistem Booking Lab',
            'subdomain' => 'kel1-lab',
            'stack' => ProjectStack::Laravel->value,
            'php_version' => '83',
            'needs_database' => '1',
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/kel1-lab.git',
            'git_branch' => 'main',
        ]);

        $project = Project::firstOrFail();
        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');
        $this->assertSame('Sistem Booking Lab', $project->project_name);

        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertTrue($project->needs_database);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        Queue::assertNothingPushed();
    }

    public function test_subdomain_must_be_unique_and_not_reserved(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 1',
            'project_title' => 'Proyek A',
            'subdomain' => 'simlab',
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/a.git',
            'status' => ProjectStatus::PendingApproval,
        ]);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 2',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Proyek B',
            'subdomain' => 'simlab',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/b.git',
        ])->assertSessionHasErrors('subdomain');

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 2',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Proyek C',
            'subdomain' => 'admin',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/c.git',
        ])->assertSessionHasErrors('subdomain');
    }

    public function test_admin_can_reject_and_student_can_edit_and_resubmit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $project = Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 2',
            'project_title' => 'Aplikasi Kasir',
            'subdomain' => 'kasir-asal',
            'stack' => ProjectStack::PhpNative,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/kasir.git',
            'status' => ProjectStatus::PendingApproval,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.projects.reject', $project), [
                'rejection_reason' => 'Nama subdomain tidak sesuai format kelompok.',
            ])
            ->assertRedirect(route('admin.projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::Rejected, $project->status);
        $this->assertSame('Nama subdomain tidak sesuai format kelompok.', $project->rejection_reason);

        $this->actingAs($student)
            ->put(route('projects.update', $project), [
                'group_name' => 'Kelompok 2',
                'team_members' => 'Andi, Budi',
                'project_title' => 'Aplikasi Kasir',
                'subdomain' => 'kel2-kasir',
                'stack' => ProjectStack::PhpNative->value,
                'php_version' => '83',
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/kasir.git',
                'git_branch' => 'main',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame('kel2-kasir', $project->subdomain);
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertNull($project->rejection_reason);
    }

    public function test_admin_approve_provisions_zip_project_and_database_then_student_can_redeploy_and_admin_deletes(): void
    {
        Storage::fake('local');
        config()->set('hosting.driver', 'mock');
        config()->set('queue.default', 'sync');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        // Create a real valid .zip file wrapped inside a single top directory
        $tmpZip = tempnam(sys_get_temp_dir(), 'pblzip');
        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('my-node-app/package.json', '{"name":"demo","scripts":{"start":"node index.js"}}');
        $zip->addFromString('my-node-app/index.js', 'console.log("ok");');
        $zip->close();

        $uploadedZip = new UploadedFile($tmpZip, 'app.zip', 'application/zip', null, true);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 4',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Realtime IoT Dashboard',
            'subdomain' => 'kel4-iot',
            'stack' => ProjectStack::NodeJs->value,
            'needs_database' => '1',
            'source_type' => 'zip',
            'zip_file' => $uploadedZip,
            'start_command' => 'node index.js',
        ])->assertRedirect();

        @unlink($tmpZip);

        $project = Project::firstOrFail();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);

        // Approve triggers ProvisionProjectJob synchronously in test env
        $this->actingAs($admin)
            ->post(route('admin.projects.approve', $project))
            ->assertRedirect(route('admin.projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::Running, $project->status);
        $this->assertNotNull($project->approved_at);
        $this->assertNotNull($project->deployed_at);
        $this->assertNotNull($project->db_name);
        $this->assertNotNull($project->db_password);
        $this->assertSame(3100, $project->app_port);

        // Student cannot access admin routes
        $this->actingAs($student)
            ->get(route('admin.projects.index'))
            ->assertForbidden();

        // Admin deletes project -> deprovisions VM 2 resources & soft-deletes record
        $this->actingAs($admin)
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));

        $deletedProject = Project::withTrashed()->findOrFail($project->id);
        $this->assertSoftDeleted($deletedProject);
        $this->assertNull($deletedProject->app_port);

        // Upload ulang oleh mahasiswa TIDAK lagi berjalan otomatis: wajib persetujuan admin
        $project2 = $this->makeRunningProject($student, 'kel4-portal2');

        Queue::fake();
        $this->actingAs($student)
            ->post(route('projects.update-request', $project2), [
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/kel4-portal2.git',
                'git_branch' => 'main',
            ])
            ->assertRedirect(route('projects.show', $project2));

        Queue::assertNotPushed(RedeployProjectJob::class);
        $this->assertSame(ProjectStatus::Running, $project2->fresh()->status);
    }

    private function makeRunningProject(User $student, string $subdomain = 'kel9-demo'): Project
    {
        return Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 9',
            'project_title' => 'Proyek Demo',
            'subdomain' => $subdomain,
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => ProjectStatus::Running,
            'approved_at' => now(),
            'deployed_at' => now(),
        ]);
    }

    public function test_reupload_creates_pending_request_and_site_keeps_running(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)
            ->post(route('projects.update-request', $project), [
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/demo-v2.git',
                'git_branch' => 'main',
                'note' => 'Perbaikan bug login',
            ])
            ->assertRedirect(route('projects.show', $project));

        Queue::assertNothingPushed();
        $this->assertSame(ProjectStatus::Running, $project->fresh()->status);
        $this->assertSame('https://github.com/example/demo.git', $project->fresh()->git_url);
        $this->assertDatabaseHas('project_update_requests', [
            'project_id' => $project->id,
            'status' => 'pending',
            'git_url' => 'https://github.com/example/demo-v2.git',
        ]);
    }

    public function test_only_one_pending_update_request_and_only_the_owner_can_submit(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $payload = [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
            'git_branch' => 'main',
        ];

        $this->actingAs($other)->post(route('projects.update-request', $project), $payload)->assertForbidden();
        $this->actingAs($student)->post(route('projects.update-request', $project), $payload)->assertRedirect();
        $this->actingAs($student)->post(route('projects.update-request', $project), $payload)->assertForbidden();

        $this->assertSame(1, $project->updateRequests()->count());
    }

    public function test_admin_approving_update_request_swaps_source_and_queues_redeploy(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)->post(route('projects.update-request', $project), [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
            'git_branch' => 'release',
        ]);
        $updateRequest = $project->updateRequests()->firstOrFail();

        $this->actingAs($student)
            ->post(route('admin.projects.update-request.approve', [$project, $updateRequest]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.projects.update-request.approve', [$project, $updateRequest]))
            ->assertRedirect(route('admin.projects.show', $project));

        Queue::assertPushed(RedeployProjectJob::class);

        $project->refresh();
        $this->assertSame(ProjectStatus::Queued, $project->status);
        $this->assertSame('https://github.com/example/demo-v2.git', $project->git_url);
        $this->assertSame('release', $project->git_branch);
        $this->assertSame('approved', $updateRequest->fresh()->status);
    }

    public function test_admin_rejecting_update_request_keeps_site_running_and_stores_reason(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)->post(route('projects.update-request', $project), [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
        ]);
        $updateRequest = $project->updateRequests()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.projects.update-request.reject', [$project, $updateRequest]), [
                'rejection_reason' => 'File .env ikut terunggah.',
            ])
            ->assertRedirect(route('admin.projects.show', $project));

        Queue::assertNothingPushed();
        $this->assertSame(ProjectStatus::Running, $project->fresh()->status);
        $this->assertSame('rejected', $updateRequest->fresh()->status);
        $this->assertSame('File .env ikut terunggah.', $updateRequest->fresh()->rejection_reason);
    }

    public function test_student_view_hides_server_logs_and_database_credentials(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);
        $project->update([
            'needs_database' => true,
            'db_name' => 'pbl_rahasia_db',
            'db_username' => 'pbl_rahasia_user',
            'db_password' => 'SuperSecret123',
            'last_error' => 'SQLSTATE rahasia di /www/wwwroot/internal',
        ]);
        $project->recordLog('provision', 'error', 'Provisioning gagal: /www/wwwroot/internal', null, null);

        $response = $this->actingAs($student)->get(route('projects.show', $project));

        $response->assertOk()
            ->assertDontSee('pbl_rahasia_db')
            ->assertDontSee('SuperSecret123')
            ->assertDontSee('/www/wwwroot/internal')
            ->assertDontSee('phpMyAdmin')
            ->assertSee('Wajib persetujuan admin');

        $this->actingAs($student)
            ->post('/projects/'.$project->id.'/fetch-logs')
            ->assertStatus(404);
    }

    public function test_apply_form_shows_reupload_approval_note(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('wajib mendapat persetujuan admin', false);
    }

    public function test_student_requesting_service_change_requires_admin_reapproval(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $project = Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 5',
            'project_title' => 'Portal Berita',
            'subdomain' => 'kel5-berita',
            'stack' => ProjectStack::StaticHtml,
            'needs_database' => false,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/berita.git',
            'status' => ProjectStatus::Running,
            'approved_at' => now(),
            'deployed_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('projects.service-change', $project), [
                'subdomain' => 'kel5-portal',
                'stack' => ProjectStack::Laravel->value,
                'needs_database' => '1',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertSame('kel5-portal', $project->subdomain);
        $this->assertTrue($project->needs_database);
    }
}
