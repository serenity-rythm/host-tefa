<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\Hosting\AaPanelClient;
use App\Services\Hosting\FileManager\AaPanelBackend;
use App\Services\Hosting\FileManager\FileManagerException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class FileManagerTest extends TestCase
{
    use RefreshDatabase;

    private string $sitesDir;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hosting.driver' => 'mock',
            'hosting.file_manager.driver' => 'local',
            'hosting.base_domain' => 'tefa.my.id',
            'hosting.aapanel.wwwroot' => '/www/wwwroot',
        ]);

        $this->sitesDir = storage_path('app/mock-sites');
        File::deleteDirectory($this->sitesDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->sitesDir);
        parent::tearDown();
    }

    private function project(User $owner, string $sub = 'alpha', array $attrs = []): Project
    {
        $project = Project::create(array_merge([
            'user_id' => $owner->id,
            'group_name' => 'Kelompok',
            'project_title' => 'Proyek '.$sub,
            'subdomain' => $sub,
            'stack' => ProjectStack::PhpNative->value,
            'php_version' => '83',
            'source_type' => 'zip',
            'status' => ProjectStatus::Running,
            'approved_at' => now(),
            'remote_path' => '/www/wwwroot/'.$sub.'.tefa.my.id',
        ], $attrs));

        File::ensureDirectoryExists($this->siteDir($sub));

        return $project;
    }

    private function siteDir(string $sub): string
    {
        return $this->sitesDir.'/'.$sub.'.tefa.my.id';
    }

    private function url(Project $p, string $name): string
    {
        return route('projects.files.'.$name, $p);
    }

    private function zip(array $entries, ?callable $tweak = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'fmz').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $body) {
            $zip->addFromString($name, $body);
        }
        if ($tweak) {
            $tweak($zip);
        }
        $zip->close();

        return new UploadedFile($path, 'site.zip', 'application/zip', null, true);
    }

    // ---------------------------------------------------------------- akses

    public function test_guest_is_redirected_and_other_users_are_forbidden(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->project($owner);

        $this->get($this->url($project, 'index'))->assertRedirect();
        $this->actingAs($other)->get($this->url($project, 'index'))->assertForbidden();
        $this->actingAs($other)->getJson($this->url($project, 'list'))->assertForbidden();
        $this->actingAs($other)->deleteJson($this->url($project, 'delete'), ['path' => '/'])->assertForbidden();
        $this->actingAs($other)->post($this->url($project, 'upload'), ['file' => UploadedFile::fake()->create('a.txt', 1)])->assertForbidden();
    }

    public function test_owner_and_admin_can_open_but_unapproved_projects_cannot(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->project($owner);

        $this->actingAs($owner)->get($this->url($project, 'index'))->assertOk()->assertSee('File Manager');
        $this->actingAs($admin)->get($this->url($project, 'index'))->assertOk();

        $pending = $this->project($owner, 'pending', ['status' => ProjectStatus::PendingApproval, 'approved_at' => null, 'remote_path' => null]);
        $this->actingAs($owner)->get($this->url($pending, 'index'))->assertForbidden();

        $provisioning = $this->project($owner, 'busy', ['status' => ProjectStatus::Provisioning]);
        $this->actingAs($owner)->getJson($this->url($provisioning, 'list'))->assertForbidden();
    }

    public function test_feature_can_be_switched_off(): void
    {
        config(['hosting.file_manager.enabled' => false]);
        $owner = User::factory()->create();
        $project = $this->project($owner);

        $this->actingAs($owner)->get($this->url($project, 'index'))->assertNotFound();
    }

    public function test_root_is_derived_from_the_project_not_the_request(): void
    {
        $owner = User::factory()->create();
        $victim = User::factory()->create();
        $mine = $this->project($owner, 'mine');
        $theirs = $this->project($victim, 'theirs');
        file_put_contents($this->siteDir('theirs').'/secret.txt', 'rahasia');

        // Parameter tambahan seperti root/site/project_id diabaikan sepenuhnya.
        $res = $this->actingAs($owner)->getJson($this->url($mine, 'list').'?path=/&root=/www/wwwroot/theirs.tefa.my.id&project_id='.$theirs->id);
        $res->assertOk();
        $this->assertSame([], $res->json('entries'));

        foreach (['../theirs.tefa.my.id', '/../theirs.tefa.my.id/secret.txt', '..%2ftheirs.tefa.my.id', 'a/../../theirs.tefa.my.id'] as $path) {
            $this->actingAs($owner)->getJson($this->url($mine, 'content').'?path='.$path)->assertStatus(403);
        }

        $this->assertFileExists($this->siteDir('theirs').'/secret.txt');
    }

    public function test_tampered_remote_path_is_refused(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner, 'evil', ['remote_path' => '/www/wwwroot/other.tefa.my.id']);

        $this->actingAs($owner)->getJson($this->url($project, 'list'))->assertStatus(409);
    }

    // ---------------------------------------------------------------- operasi

    public function test_create_edit_rename_and_delete_flow(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $this->postJson($this->url($project, 'create'), ['path' => '/', 'name' => 'src', 'type' => 'dir'])->assertOk();
        $this->postJson($this->url($project, 'create'), ['path' => '/src', 'name' => 'index.php', 'type' => 'file'])->assertOk();
        $this->postJson($this->url($project, 'create'), ['path' => '/src', 'name' => 'index.php', 'type' => 'file'])->assertStatus(409);

        $read = $this->getJson($this->url($project, 'content').'?path=/src/index.php')->assertOk();
        $content = "<?php\n\necho 'halo';\n\n";   // spasi/baris kosong di ujung harus tetap utuh
        $saved = $this->putJson($this->url($project, 'save'), [
            'path' => '/src/index.php',
            'content_b64' => base64_encode($content),
            'mtime' => $read->json('mtime'),
        ])->assertOk();

        $this->assertSame($content, file_get_contents($this->siteDir('alpha').'/src/index.php'));
        $this->assertNotNull($saved->json('mtime'));

        $this->postJson($this->url($project, 'rename'), ['path' => '/src/index.php', 'name' => 'home.php'])->assertOk();
        $this->assertFileExists($this->siteDir('alpha').'/src/home.php');
        $this->assertFileDoesNotExist($this->siteDir('alpha').'/src/index.php');

        $list = $this->getJson($this->url($project, 'list').'?path=/src')->assertOk();
        $this->assertSame(['home.php'], array_column($list->json('entries'), 'name'));

        $this->deleteJson($this->url($project, 'delete'), ['path' => '/src'])->assertOk();
        $this->assertDirectoryDoesNotExist($this->siteDir('alpha').'/src');

        $this->assertGreaterThanOrEqual(4, $project->deploymentLogs()->where('action', 'files')->count());
    }

    public function test_save_detects_concurrent_change_and_empty_content_is_allowed(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);
        file_put_contents($this->siteDir('alpha').'/a.txt', 'v1');

        $this->putJson($this->url($project, 'save'), ['path' => '/a.txt', 'content_b64' => '', 'mtime' => 1])->assertStatus(409);
        $this->putJson($this->url($project, 'save'), ['path' => '/a.txt', 'content_b64' => ''])->assertOk();
        $this->assertSame('', file_get_contents($this->siteDir('alpha').'/a.txt'));
    }

    public function test_binary_and_oversized_files_are_not_editable(): void
    {
        config(['hosting.file_manager.max_edit_kb' => 1]);
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        file_put_contents($this->siteDir('alpha').'/logo.png', "\x89PNG");
        file_put_contents($this->siteDir('alpha').'/big.txt', str_repeat('x', 2048));
        file_put_contents($this->siteDir('alpha').'/latin1.txt', "caf\xE9");

        $this->getJson($this->url($project, 'content').'?path=/logo.png')->assertStatus(422);
        $this->getJson($this->url($project, 'content').'?path=/big.txt')->assertStatus(422);
        $this->getJson($this->url($project, 'content').'?path=/latin1.txt')->assertStatus(422);
        $this->putJson($this->url($project, 'save'), ['path' => '/big.txt', 'content_b64' => base64_encode(str_repeat('y', 2048))])->assertStatus(422);

        $entries = collect($this->getJson($this->url($project, 'list'))->json('entries'))->keyBy('name');
        $this->assertFalse($entries['logo.png']['editable']);
        $this->assertFalse($entries['big.txt']['editable']);
    }

    public function test_user_ini_and_dangerous_names_are_untouchable(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);
        file_put_contents($this->siteDir('alpha').'/.user.ini', 'open_basedir=/www/wwwroot/alpha.tefa.my.id/');

        $this->getJson($this->url($project, 'content').'?path=/.user.ini')->assertStatus(403);
        $this->deleteJson($this->url($project, 'delete'), ['path' => '/.user.ini'])->assertStatus(403);
        $this->postJson($this->url($project, 'rename'), ['path' => '/.user.ini', 'name' => 'x.txt'])->assertStatus(403);
        $this->postJson($this->url($project, 'create'), ['path' => '/', 'name' => '.user.ini', 'type' => 'file'])->assertStatus(403);
        $this->post($this->url($project, 'upload'), ['file' => UploadedFile::fake()->createWithContent('.user.ini', 'x')], ['Accept' => 'application/json'])->assertStatus(403);
        $this->assertSame('open_basedir=/www/wwwroot/alpha.tefa.my.id/', file_get_contents($this->siteDir('alpha').'/.user.ini'));

        foreach (['a;b', '$(id)', 'x|y', '../x'] as $bad) {
            $this->postJson($this->url($project, 'create'), ['path' => '/', 'name' => $bad, 'type' => 'file'])->assertStatus(422);
        }
        $this->postJson($this->url($project, 'create'), ['path' => '/', 'name' => 'my dir', 'type' => 'dir'])->assertStatus(422);
        $this->deleteJson($this->url($project, 'delete'), ['path' => '/'])->assertStatus(422);
    }

    public function test_symlinks_cannot_be_followed(): void
    {
        $owner = User::factory()->create();
        $victim = User::factory()->create();
        $project = $this->project($owner);
        $this->project($victim, 'other');
        file_put_contents($this->siteDir('other').'/secret.txt', 'rahasia');
        $this->actingAs($owner);

        symlink($this->siteDir('other'), $this->siteDir('alpha').'/portal');
        symlink($this->siteDir('other').'/secret.txt', $this->siteDir('alpha').'/leak.txt');

        $this->getJson($this->url($project, 'list').'?path=/portal')->assertStatus(403);
        $this->getJson($this->url($project, 'content').'?path=/portal/secret.txt')->assertStatus(403);
        $this->getJson($this->url($project, 'content').'?path=/leak.txt')->assertStatus(403);
        $this->putJson($this->url($project, 'save'), ['path' => '/leak.txt', 'content_b64' => base64_encode('hack')])->assertStatus(403);
        $this->postJson($this->url($project, 'create'), ['path' => '/portal', 'name' => 'new.txt', 'type' => 'file'])->assertStatus(403);

        // Symlink tampak terkunci di daftar, dan menghapusnya tidak menyentuh target.
        $entries = collect($this->getJson($this->url($project, 'list'))->json('entries'))->keyBy('name');
        $this->assertTrue($entries['portal']['locked']);
        $this->deleteJson($this->url($project, 'delete'), ['path' => '/portal'])->assertOk();
        $this->assertFileExists($this->siteDir('other').'/secret.txt');
        $this->assertSame('rahasia', file_get_contents($this->siteDir('other').'/secret.txt'));
    }

    // ---------------------------------------------------------------- unggah & zip

    public function test_upload_conflicts_require_overwrite(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $file = fn (string $body) => UploadedFile::fake()->createWithContent('note.txt', $body);
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $file('satu')], ['Accept' => 'application/json'])->assertOk();
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $file('dua')], ['Accept' => 'application/json'])->assertStatus(409);
        $this->assertSame('satu', file_get_contents($this->siteDir('alpha').'/note.txt'));
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $file('dua'), 'overwrite' => 1], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('dua', file_get_contents($this->siteDir('alpha').'/note.txt'));
    }

    public function test_upload_respects_size_limit_and_quota(): void
    {
        $owner = User::factory()->create(['role' => 'student', 'account_type' => 'mahasiswa']);
        $project = $this->project($owner);
        $this->actingAs($owner);

        config(['hosting.file_manager.max_upload_mb' => 1]);
        $big = UploadedFile::fake()->create('big.bin', 2048);
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $big], ['Accept' => 'application/json'])->assertStatus(422);

        config(['hosting.file_manager.max_upload_mb' => 50, 'hosting.student_storage_mb' => 1]);
        file_put_contents($this->siteDir('alpha').'/existing.dat', str_repeat('x', 900 * 1024));
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => UploadedFile::fake()->create('more.dat', 300)], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_zip_upload_extracts_and_is_not_kept(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $zip = $this->zip(['index.html' => '<h1>hi</h1>', 'assets/app.js' => 'console.log(1)', 'assets/' => '']);
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $zip, 'extract' => 1], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame('<h1>hi</h1>', file_get_contents($this->siteDir('alpha').'/index.html'));
        $this->assertFileExists($this->siteDir('alpha').'/assets/app.js');
        $this->assertFileDoesNotExist($this->siteDir('alpha').'/site.zip');
    }

    public function test_zip_without_extract_is_stored_then_can_be_extracted_locally(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $zip = $this->zip(['a/b.txt' => 'dalam']);
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $zip, 'extract' => 0], ['Accept' => 'application/json'])->assertOk();
        $this->assertFileExists($this->siteDir('alpha').'/site.zip');

        $this->postJson($this->url($project, 'create'), ['path' => '/', 'name' => 'out', 'type' => 'dir'])->assertOk();
        $this->postJson($this->url($project, 'extract'), ['path' => '/site.zip', 'destination' => '/out'])->assertOk();
        $this->assertSame('dalam', file_get_contents($this->siteDir('alpha').'/out/a/b.txt'));
    }

    public function test_malicious_zips_are_rejected_and_extract_nothing(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $bad = [
            'zip slip' => $this->zip(['../../escape.txt' => 'x']),
            'absolute' => $this->zip(['/etc/cron.d/evil' => 'x']),
            'user.ini' => $this->zip(['sub/.user.ini' => 'open_basedir=/']),
            'shell name' => $this->zip(['a$(id).txt' => 'x']),
            'symlink' => $this->zip(['link' => '/etc/passwd'], function (ZipArchive $z) {
                $z->setExternalAttributesName('link', ZipArchive::OPSYS_UNIX, 0120777 << 16);
            }),
        ];

        foreach ($bad as $label => $zip) {
            $status = $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $zip, 'extract' => 1], ['Accept' => 'application/json'])->status();
            $this->assertContains($status, [403, 422], 'ZIP "'.$label.'" harus ditolak.');
        }

        $this->assertSame([], array_values(array_diff(scandir($this->siteDir('alpha')), ['.', '..'])));
        $this->assertFileDoesNotExist(storage_path('app/escape.txt'));
    }

    public function test_extraction_refuses_to_write_through_existing_symlink(): void
    {
        $owner = User::factory()->create();
        $project = $this->project($owner);
        $this->actingAs($owner);

        $outside = sys_get_temp_dir().'/fm-outside-'.uniqid();
        mkdir($outside);
        symlink($outside, $this->siteDir('alpha').'/jump');

        $zip = $this->zip(['jump/pwned.txt' => 'x']);
        $this->post($this->url($project, 'upload'), ['path' => '/', 'file' => $zip, 'extract' => 1], ['Accept' => 'application/json'])->assertStatus(403);
        $this->assertFileDoesNotExist($outside.'/pwned.txt');
        File::deleteDirectory($outside);
    }

    // ---------------------------------------------------------------- backend aaPanel

    private function aaPanelBackend(): AaPanelBackend
    {
        config(['hosting.aapanel.url' => 'https://panel.test:8888', 'hosting.aapanel.api_key' => 'k']);

        return new AaPanelBackend(new AaPanelClient, '/www/wwwroot/alpha.tefa.my.id');
    }

    /** Baris GetDir aaPanel dengan 12 kolom: nama;ukuran;mtime;izin;pemilik;tautan;id;composer;favorit;bagikan;ps;pin */
    private function row(string $name, int $size = 100, string $link = ''): string
    {
        return implode(';', [$name, $size, 1700000000, '755', 'www', $link, '', '', '', '', '', '0']);
    }

    private function dirListing(string $path, array $dirs = [], array $files = []): array
    {
        return ['PATH' => $path, 'DIR' => $dirs, 'FILES' => $files];
    }

    public function test_aapanel_backend_rejects_wwwroot_fallback_listing(): void
    {
        // aaPanel membalas isi /www/wwwroot bila path yang diminta tidak ada.
        Http::fake(['*' => Http::response($this->dirListing('/www/wwwroot', [$this->row('bob.tefa.my.id', 4096)], []))]);

        $this->expectException(FileManagerException::class);
        $this->aaPanelBackend()->list([], 100);
    }

    public function test_aapanel_backend_refuses_symlink_in_path_chain_and_never_reads_through_it(): void
    {
        Http::fake(function ($request) {
            $path = $request['path'] ?? '';
            if (str_contains($request->url(), 'GetDir')) {
                return Http::response($path === '/www/wwwroot/alpha.tefa.my.id'
                    ? $this->dirListing($path, [$this->row('portal', 4096, '/www/wwwroot/bob.tefa.my.id')])
                    : $this->dirListing($path));
            }

            return Http::response(['status' => true, 'data' => 'LEAK', 'encoding' => 'utf-8']);
        });

        try {
            $this->aaPanelBackend()->read(['portal', 'secret.txt'], 1024);
            $this->fail('Symlink seharusnya ditolak.');
        } catch (FileManagerException $e) {
            $this->assertSame(403, $e->status());
        }

        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'GetFileBody'));
    }

    public function test_aapanel_backend_builds_absolute_paths_only_under_root_and_parses_listing(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'GetDir')) {
                return Http::response($this->dirListing('/www/wwwroot/alpha.tefa.my.id',
                    [$this->row('css', 4096)],
                    [$this->row('index.php', 120)]));
            }

            return Http::response(['status' => true, 'msg' => 'ok']);
        });

        $backend = $this->aaPanelBackend();
        $entries = $backend->list([], 100);
        $this->assertSame(['css', 'index.php'], array_column($entries, 'name'));
        $this->assertSame('dir', $entries[0]['type']);
        $this->assertSame(120, $entries[1]['size']);
        $this->assertFalse($entries[1]['symlink']);

        $backend->createFile(['newfile.txt']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'CreateFile') && $r['path'] === '/www/wwwroot/alpha.tefa.my.id/newfile.txt');
    }

    public function test_aapanel_backend_refuses_to_delete_folders_with_shell_special_names(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'GetDir')) {
                return Http::response($this->dirListing('/www/wwwroot/alpha.tefa.my.id', [$this->row('(group)', 4096)]));
            }

            return Http::response(['status' => true]);
        });

        try {
            $this->aaPanelBackend()->delete(['(group)']);
            $this->fail('Seharusnya ditolak.');
        } catch (FileManagerException) {
            $this->addToAssertionCount(1);
        }

        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'DeleteDir'));
    }

    public function test_aapanel_backend_blocks_editing_config_like_paths(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'GetDir')) {
                $path = $request['path'];

                return Http::response($path === '/www/wwwroot/alpha.tefa.my.id'
                    ? $this->dirListing($path, [$this->row('rewrite', 4096)])
                    : $this->dirListing($path, [], [$this->row('x.conf', 10)]));
            }

            return Http::response(['status' => true, 'data' => 'x', 'encoding' => 'utf-8']);
        });

        $backend = $this->aaPanelBackend();
        try {
            $backend->read(['rewrite', 'x.conf'], 1024);
            $this->fail('Seharusnya ditolak.');
        } catch (FileManagerException $e) {
            $this->assertSame(403, $e->status());
        }

        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'GetFileBody'));
    }
}
