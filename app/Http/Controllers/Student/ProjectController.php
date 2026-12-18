<?php

namespace App\Http\Controllers\Student;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestProjectUpdateRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Plan;
use App\Models\Project;
use App\Models\ProjectUpdateRequest;
use App\Models\User;
use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public const STUDENT_ONLY_MESSAGE = 'Pengajuan hosting PBL hanya untuk mahasiswa. Hubungi admin bila Anda perlu akses mahasiswa.';

    public function index(Request $request): View
    {
        $projects = $request->user()
            ->projects()
            ->with(['pendingUpdateRequest', 'paymentOrder.payments', 'plan'])
            ->latest()
            ->paginate(12);

        return view('student.projects.index', compact('projects'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->user()->canSubmitHosting()) {
            return redirect()->route('projects.index')->with('error', self::STUDENT_ONLY_MESSAGE);
        }

        if ($request->user()->hasReachedProjectLimit()) {
            return redirect()->route('projects.index')->with('error', StoreProjectRequest::LIMIT_MESSAGE);
        }

        $selectedPlan = null;
        $allowedStacks = [];
        $allowedPhpVersions = [];
        $allowDatabase = false;
        $maxDatabases = 0;
        if ($request->user()->isUmum()) {
            $planId = $request->integer('plan');
            $selectedPlan = $planId
                ? Plan::active()->whereKey($planId)->first()
                : null;
            if ($selectedPlan) {
                $allowedStacks = $selectedPlan->allowed_stacks ?? [];
                $allowedPhpVersions = $selectedPlan->allowed_php_versions ?? [];
                $allowDatabase = (bool) $selectedPlan->allow_database;
                $maxDatabases = (int) $selectedPlan->max_databases;
            }
        } else {
            $allowedStacks = (array) config('stacks.student_defaults.allowed_stacks', []);
            $allowedPhpVersions = (array) config('stacks.student_defaults.allowed_php_versions', []);
            $allowDatabase = (bool) config('stacks.student_defaults.allow_database', true);
            $maxDatabases = (int) config('stacks.student_defaults.max_databases', 1);
        }

        return view('student.projects.create', [
            'stacks' => $allowedStacks,
            'allowedPhpVersions' => $allowedPhpVersions,
            'allowDatabase' => $allowDatabase,
            'maxDatabases' => $maxDatabases,
            'baseDomain' => config('hosting.base_domain'),
            'defaultGroup' => $request->user()->group_default,
            'plans' => $request->user()->isUmum() ? Plan::active()->get() : collect(),
            'selectedPlan' => $selectedPlan,
        ]);
    }

    public function store(StoreProjectRequest $request, MidtransSnapService $midtrans): RedirectResponse
    {
        $data = $request->validated();
        $zipPath = null;

        if ($data['source_type'] === 'zip' && $request->hasFile('zip_file')) {
            $zipPath = $request->file('zip_file')->storeAs(
                'project-uploads',
                Str::uuid().'.zip',
                'local'
            );
        }

        $project = DB::transaction(function () use ($request, $data, $zipPath) {
            // Kunci baris akun agar dua permintaan bersamaan tidak lolos batas pengajuan.
            $user = User::whereKey($request->user()->id)->lockForUpdate()->first();
            if ($user->hasReachedProjectLimit()) {
                return null;
            }

            $plan = $user->isUmum() && isset($data['plan_id'])
                ? Plan::active()->whereKey($data['plan_id'])->first()
                : null;

            if ($user->isUmum() && ! $plan) {
                throw ValidationException::withMessages(['plan_id' => 'Pilih paket yang Tampil dan tersedia.']);
            }

            return Project::create([
                'user_id' => $request->user()->id,
                'group_name' => $data['group_name'] ?? null,
                'team_members' => $data['team_members'] ?? null,
                'project_title' => $data['project_title'] ?? null,
                'project_name' => $data['project_name'],
                'description' => $data['description'] ?? null,
                'subdomain' => $data['subdomain'],
                'stack' => $data['stack'],
                'php_version' => $data['php_version'] ?? config('hosting.aapanel.default_php_version', '83'),
                'needs_database' => (bool) ($data['needs_database'] ?? false),
                'source_type' => $data['source_type'],
                'zip_path' => $zipPath,
                'git_url' => $data['source_type'] === 'git' ? ($data['git_url'] ?? null) : null,
                'git_branch' => ($data['git_branch'] ?? null) ?: 'main',
                'start_command' => $data['start_command'] ?? null,
                'account_type' => $user->isMahasiswa() ? 'mahasiswa' : 'umum',
                'plan_id' => $plan?->id,
                'price' => $plan ? $plan->priceFor($user) : 0,
                'billing_period' => $plan?->billing_period,
                'payment_status' => $plan ? 'menunggu_pembayaran' : 'gratis',
                'allowed_stacks' => $plan ? ($plan->allowed_stacks ?? []) : (array) config('stacks.student_defaults.allowed_stacks', []),
                'allowed_php_versions' => $plan ? ($plan->allowed_php_versions ?? []) : (array) config('stacks.student_defaults.allowed_php_versions', []),
                'allow_database' => $plan ? (bool) $plan->allow_database : (bool) config('stacks.student_defaults.allow_database', true),
                'max_databases' => $plan ? (int) $plan->max_databases : (int) config('stacks.student_defaults.max_databases', 1),
                'status' => $plan ? ProjectStatus::PendingPayment : ProjectStatus::PendingApproval,
            ]);
        });

        if ($project === null) {
            if ($zipPath) {
                Storage::disk('local')->delete($zipPath);
            }

            return redirect()->route('projects.index')->with('error', StoreProjectRequest::LIMIT_MESSAGE);
        }

        if ($project->payment_status === 'menunggu_pembayaran') {
            try {
                $checkout = $midtrans->checkout($project, $request->user());
            } catch (\Throwable $exception) {
                report($exception);

                return redirect()
                    ->route('projects.show', $project)
                    ->with('error', 'Pengajuan tersimpan, tetapi sesi pembayaran belum dapat dibuat. Silakan coba lagi.');
            }

            $project->recordLog('submit', 'info', 'Pengajuan tersimpan. Menunggu pembayaran Midtrans.', null, $request->user()->id);

            return redirect()
                ->route('projects.show', $project)
                ->with('snap_token', $checkout['token'])
                ->with('success', 'Pengajuan tersimpan. Selesaikan pembayaran untuk mengirimnya ke persetujuan admin.');
        }

        $project->recordLog('submit', 'info', 'Pengajuan hosting gratis disimpan. Menunggu persetujuan admin.', null, $request->user()->id);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Pengajuan berhasil dikirim. Menunggu persetujuan admin.');
    }

    public function startPayment(Request $request, Project $project, MidtransSnapService $midtrans): JsonResponse|RedirectResponse
    {
        $this->authorizeOwnership($request, $project);
        abort_unless($request->user()->isUmum(), 403);
        abort_unless($project->status === ProjectStatus::PendingPayment, 422);

        try {
            $checkout = $midtrans->checkout($project, $request->user());
        } catch (\Throwable $exception) {
            report($exception);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi pembayaran belum dapat dibuat. Silakan coba lagi.'], 502);
            }

            return redirect()->route('projects.show', $project)->with('error', 'Sesi pembayaran belum dapat dibuat. Silakan coba lagi.');
        }

        if ($request->expectsJson()) {
            return response()->json(['token' => $checkout['token']]);
        }

        return redirect()->route('projects.show', $project)->with('snap_token', $checkout['token']);
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorizeOwnership($request, $project);

        $project->load([
            'paymentOrder.payments',
            'deploymentLogs' => fn ($query) => $query->limit(30),
            'updateRequests',
        ]);

        // Mahasiswa hanya menerima ringkasan ramah; pesan mentah server tetap khusus admin.
        $history = $project->deploymentLogs
            ->map(fn ($log) => ['log' => $log, 'summary' => $log->studentSummary()])
            ->filter(fn ($row) => $row['summary'] !== null)
            ->take(20)
            ->values();

        $pendingUpdate = $project->updateRequests->firstWhere('status', ProjectUpdateRequest::PENDING);
        $lastUpdate = $project->updateRequests->first();

        return view('student.projects.show', [
            'project' => $project,
            'stacks' => ProjectStack::cases(),
            'history' => $history,
            'pendingUpdate' => $pendingUpdate,
            'rejectedUpdate' => $lastUpdate && $lastUpdate->status === ProjectUpdateRequest::REJECTED ? $lastUpdate : null,
            'canRequestUpdate' => $project->canStudentRedeploy() && $pendingUpdate === null,
            'showDatabaseCredentials' => (bool) config('hosting.student_can_view_database', false),
            'phpmyadminUrl' => config('hosting.phpmyadmin_url'),
            'dbHost' => config('hosting.database.host', '127.0.0.1'),
        ]);
    }

    public function edit(Request $request, Project $project): View
    {
        $this->authorizeOwnership($request, $project);

        abort_unless($project->isEditableByStudent(), 403, 'Proyek yang sudah disetujui tidak dapat diedit langsung dari halaman ini.');

        $allowedStacks = $project->allowed_stacks ?: (array) config('stacks.student_defaults.allowed_stacks', []);
        $allowedPhpVersions = $project->allowed_php_versions ?: (array) config('stacks.student_defaults.allowed_php_versions', []);
        $allowDatabase = $project->allowed_stacks
            ? (bool) $project->allow_database
            : (bool) config('stacks.student_defaults.allow_database', true);
        $maxDatabases = $project->allowed_stacks
            ? (int) $project->max_databases
            : (int) config('stacks.student_defaults.max_databases', 1);

        return view('student.projects.edit', [
            'project' => $project,
            'stacks' => $allowedStacks,
            'allowedPhpVersions' => $allowedPhpVersions,
            'allowDatabase' => $allowDatabase,
            'maxDatabases' => $maxDatabases,
            'baseDomain' => config('hosting.base_domain'),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $zipPath = $project->zip_path;

        if ($data['source_type'] === 'zip' && $request->hasFile('zip_file')) {
            if ($zipPath && Storage::disk('local')->exists($zipPath)) {
                Storage::disk('local')->delete($zipPath);
            }
            $zipPath = $request->file('zip_file')->storeAs(
                'project-uploads',
                Str::uuid().'.zip',
                'local'
            );
        } elseif ($data['source_type'] === 'git' && $zipPath && Storage::disk('local')->exists($zipPath)) {
            Storage::disk('local')->delete($zipPath);
            $zipPath = null;
        }

        $project->update([
            'group_name' => $data['group_name'] ?? null,
            'team_members' => $data['team_members'] ?? null,
            'project_title' => $data['project_title'] ?? null,
            'project_name' => $data['project_name'],
            'description' => $data['description'] ?? null,
            'subdomain' => $data['subdomain'],
            'stack' => $data['stack'],
            'php_version' => $data['php_version'] ?? $project->php_version,
            'needs_database' => (bool) ($data['needs_database'] ?? false),
            'source_type' => $data['source_type'],
            'zip_path' => $zipPath,
            'git_url' => $data['source_type'] === 'git' ? ($data['git_url'] ?? null) : null,
            'git_branch' => ($data['git_branch'] ?? null) ?: 'main',
            'start_command' => $data['start_command'] ?? null,
            'status' => ProjectStatus::PendingApproval,
            'rejection_reason' => null,
        ]);

        $project->recordLog('resubmit', 'info', 'Pengajuan diperbarui oleh mahasiswa dan menunggu persetujuan admin.', null, $request->user()->id);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Pengajuan diperbarui. Menunggu persetujuan admin.');
    }

    /**
     * Upload ulang kode untuk situs yang sudah aktif TIDAK langsung berjalan.
     * Pengajuan disimpan terpisah, situs lama tetap aktif, dan admin yang memutuskan.
     */
    public function requestUpdate(RequestProjectUpdateRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $zipPath = null;

        if ($data['source_type'] === 'zip' && $request->hasFile('zip_file')) {
            $zipPath = $request->file('zip_file')->storeAs(
                'project-uploads',
                Str::uuid().'.zip',
                'local'
            );
        }

        try {
            DB::transaction(function () use ($request, $project, $data, $zipPath): void {
                $locked = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->canRequestUpdate(), 403, 'Masih ada pengajuan upload ulang yang menunggu persetujuan admin.');

                $locked->updateRequests()->create([
                    'user_id' => $request->user()->id,
                    'source_type' => $data['source_type'],
                    'zip_path' => $zipPath,
                    'git_url' => $data['source_type'] === 'git' ? ($data['git_url'] ?? null) : null,
                    'git_branch' => $data['source_type'] === 'git' ? (($data['git_branch'] ?? null) ?: ($locked->git_branch ?: 'main')) : null,
                    'start_command' => $data['start_command'] ?? null,
                    'note' => $data['note'] ?? null,
                    'status' => ProjectUpdateRequest::PENDING,
                ]);

                $locked->recordLog('update_request', 'info', 'Mahasiswa mengajukan upload ulang kode. Menunggu persetujuan admin.', null, $request->user()->id);
            });
        } catch (\Throwable $e) {
            if ($zipPath && Storage::disk('local')->exists($zipPath)) {
                Storage::disk('local')->delete($zipPath);
            }

            throw $e;
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Pengajuan upload ulang terkirim. Situs Anda tetap berjalan dengan versi saat ini sampai admin menyetujui.');
    }

    public function cancelUpdate(Request $request, Project $project, ProjectUpdateRequest $updateRequest): RedirectResponse
    {
        abort_unless($project->user_id === $request->user()->id, 403);
        abort_unless($updateRequest->project_id === $project->id, 404);

        if (! $updateRequest->isPending()) {
            return back()->with('error', 'Hanya pengajuan yang masih menunggu persetujuan yang dapat dibatalkan.');
        }

        if ($updateRequest->zip_path && Storage::disk('local')->exists($updateRequest->zip_path)) {
            Storage::disk('local')->delete($updateRequest->zip_path);
        }

        $updateRequest->update([
            'status' => ProjectUpdateRequest::CANCELLED,
            'zip_path' => null,
        ]);

        $project->recordLog('update_cancel', 'info', 'Mahasiswa membatalkan pengajuan upload ulang.', null, $request->user()->id);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Pengajuan upload ulang dibatalkan.');
    }

    public function requestServiceChange(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeOwnership($request, $project);

        if (! $project->canStudentRedeploy()) {
            return back()->with('error', 'Perubahan layanan hanya dapat diajukan untuk proyek yang sudah disetujui dan tidak sedang diproses.');
        }

        $reserved = config('hosting.reserved_subdomains', []);
        $request->merge([
            'subdomain' => strtolower(trim((string) $request->input('subdomain'))),
        ]);

        $data = $request->validate([
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:40',
                'regex:/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])?$/',
                Rule::notIn($reserved),
                Rule::unique('projects', 'subdomain')->ignore($project->id)->whereNull('deleted_at'),
            ],
            'stack' => ['required', new Enum(ProjectStack::class)],
            'needs_database' => ['nullable', 'boolean'],
        ]);

        $project->update([
            'subdomain' => $data['subdomain'],
            'stack' => $data['stack'],
            'needs_database' => (bool) ($data['needs_database'] ?? false),
            'status' => ProjectStatus::PendingApproval,
            'rejection_reason' => null,
        ]);

        $project->recordLog(
            'service_change',
            'info',
            'Mahasiswa mengajukan perubahan subdomain/stack/layanan DB. Menunggu persetujuan ulang admin.',
            null,
            $request->user()->id
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Perubahan subdomain/layanan disimpan dan menunggu persetujuan admin.');
    }

    protected function authorizeOwnership(Request $request, Project $project): void
    {
        $user = $request->user();
        abort_unless($user && ($project->user_id === $user->id || $user->isAdmin()), 403);
    }
}
