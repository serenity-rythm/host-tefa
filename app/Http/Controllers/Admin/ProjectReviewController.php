<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Jobs\DeleteProjectJob;
use App\Jobs\ProvisionProjectJob;
use App\Jobs\RedeployProjectJob;
use App\Models\Project;
use App\Models\ProjectUpdateRequest;
use App\Services\Hosting\ArchiveSecurityValidator;
use App\Services\Hosting\ServerStatus;
use App\Support\Search;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectReviewController extends Controller
{
    /** Status yang digabung menjadi satu tab "Diproses". */
    private const PROCESSING_STATUSES = ['queued', 'provisioning', 'deleting'];

    public function index(Request $request, ServerStatus $serverStatus): View
    {
        // Filter status: salah satu nilai ProjectStatus, atau "processing" (antrean + diproses + dihapus).
        $statusFilter = $request->query('status');
        $statusFilter = is_string($statusFilter) && ($statusFilter === 'processing' || ProjectStatus::tryFrom($statusFilter))
            ? $statusFilter
            : null;

        $stackRaw = $request->query('stack');
        $stackFilter = is_string($stackRaw) && ProjectStack::tryFrom($stackRaw) ? $stackRaw : null;

        // Semester: bawaan = semester berjalan, "all" = semua semester.
        $semesters = Project::semesterOptions();
        $currentSemester = Project::semesterFor();
        $semesterRaw = $request->query('semester');
        $semester = match (true) {
            $semesterRaw === 'all' => null,
            is_string($semesterRaw) && array_key_exists($semesterRaw, $semesters) => $semesterRaw,
            default => $currentSemester,
        };

        $q = Search::clean($request->query('q'));

        $query = Project::with(['user', 'pendingUpdateRequest', 'paymentOrder.payments'])->latest();
        if ($semester) {
            $query->where('semester', $semester);
        }
        if ($stackFilter) {
            $query->where('stack', $stackFilter);
        }
        if ($statusFilter === 'processing') {
            $query->whereIn('status', self::PROCESSING_STATUSES);
        } elseif ($statusFilter) {
            $query->where('status', $statusFilter);
        }
        if ($q !== '') {
            $needle = Search::needle($q);
            $query->where(function ($w) use ($q, $needle) {
                Search::apply($w, $q, ['projects.project_name', 'projects.project_title', 'projects.subdomain', 'projects.group_name', 'projects.team_members']);
                $w->orWhereHas('user', fn ($u) => $u
                    ->whereRaw("users.name LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereRaw("users.email LIKE ? ESCAPE '!'", [$needle]));
            });
        }

        $projects = $query->paginate(10)->withQueryString();

        // Angka kartu dan tab mengikuti semester terpilih (bukan pencarian/stack).
        $counts = Project::query()
            ->when($semester, fn ($p) => $p->where('semester', $semester))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $processing = collect(self::PROCESSING_STATUSES)->sum(fn ($status) => (int) ($counts[$status] ?? 0));
        $failed = (int) ($counts[ProjectStatus::Failed->value] ?? 0);

        $tabs = [
            ['key' => null, 'label' => 'Semua', 'count' => (int) $counts->sum()],
            ['key' => ProjectStatus::PendingApproval->value, 'label' => 'Menunggu', 'count' => (int) ($counts[ProjectStatus::PendingApproval->value] ?? 0)],
            ['key' => ProjectStatus::Running->value, 'label' => 'Aktif', 'count' => (int) ($counts[ProjectStatus::Running->value] ?? 0)],
            ['key' => ProjectStatus::Rejected->value, 'label' => 'Ditolak', 'count' => (int) ($counts[ProjectStatus::Rejected->value] ?? 0)],
        ];
        // Status lain hanya muncul bila ada isinya, supaya tampilan bawaan tetap ringkas.
        if ($failed > 0 || $statusFilter === ProjectStatus::Failed->value) {
            $tabs[] = ['key' => ProjectStatus::Failed->value, 'label' => 'Gagal', 'count' => $failed];
        }
        if ($processing > 0 || $statusFilter === 'processing') {
            $tabs[] = ['key' => 'processing', 'label' => 'Diproses', 'count' => $processing];
        }

        return view('admin.projects.index', [
            'projects' => $projects,
            'counts' => $counts,
            'tabs' => $tabs,
            'pendingUpdates' => ProjectUpdateRequest::where('status', ProjectUpdateRequest::PENDING)->count(),
            'statusFilter' => $statusFilter,
            'stackFilter' => $stackFilter,
            'stacks' => ProjectStack::cases(),
            'semester' => $semester,
            'semesters' => $semesters,
            'currentSemester' => $currentSemester,
            'q' => $q,
            'server' => $serverStatus->get(),
            'activeDatabases' => Project::where('status', ProjectStatus::Running)->whereNotNull('db_name')->count(),
        ]);
    }

    /**
     * Segarkan status server aaPanel VM 2 (melewati cache).
     */
    public function syncAaPanel(ServerStatus $serverStatus): RedirectResponse
    {
        $status = $serverStatus->refresh();

        return match ($status['state']) {
            'online' => back()->with('success', 'aaPanel VM 2 terhubung. RAM '.($status['ram'] ?? '?').'%, Disk '.($status['disk'] ?? '?').'%.'),
            'mock' => back()->with('success', 'Mode simulasi aktif (HOSTING_DRIVER=mock). Tidak ada koneksi ke aaPanel yang dicek.'),
            default => back()->with('error', 'aaPanel VM 2 tidak dapat dihubungi: '.($status['error'] ?: 'tidak ada respons').'.'),
        };
    }

    /**
     * Cleanup akhir semester: hapus semua proyek pada satu semester beserta site, folder, dan databasenya.
     */
    public function cleanupSemester(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'semester' => ['required', 'string', 'max:20'],
            'confirm' => ['required', Rule::in(['HAPUS'])],
        ], [
            'confirm.required' => 'Ketik HAPUS untuk mengonfirmasi cleanup semester.',
            'confirm.in' => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi cleanup semester.',
        ]);

        $projects = Project::where('semester', $data['semester'])->get();
        if ($projects->isEmpty()) {
            return back()->with('error', 'Tidak ada proyek pada '.$data['semester'].'.');
        }

        $adminId = $request->user()->id;
        $done = 0;
        $skipped = [];

        foreach ($projects as $project) {
            if ($this->deleteProject($project, $adminId)) {
                $done++;
            } else {
                $skipped[] = $project->subdomain.' ('.$project->status->label().')';
            }
        }

        $redirect = back()->with($done ? 'success' : 'error',
            "Cleanup {$data['semester']}: {$done} proyek dalam proses penghapusan".($skipped ? ', '.count($skipped).' dilewati karena sedang diproses.' : '.'));

        return $skipped ? $redirect->with('import_problems', $skipped) : $redirect;
    }

    public function show(Project $project, ArchiveSecurityValidator $validator): View
    {
        $project->load([
            'user',
            'approver',
            'deploymentLogs' => fn ($query) => $query->limit(50),
            'deploymentLogs.triggeredBy',
            'updateRequests.reviewer',
        ]);

        $pendingUpdate = $project->updateRequests->firstWhere('status', ProjectUpdateRequest::PENDING);

        return view('admin.projects.show', [
            'project' => $project,
            'pendingUpdate' => $pendingUpdate,
            'sourceReview' => $this->buildSourceReview(
                $validator, $project->source_type, $project->zip_path, $project->git_url, $project->git_branch
            ),
            'pendingSourceReview' => $pendingUpdate
                ? $this->buildSourceReview(
                    $validator, $pendingUpdate->source_type, $pendingUpdate->zip_path, $pendingUpdate->git_url, $pendingUpdate->git_branch
                )
                : null,
            'phpmyadminUrl' => config('hosting.phpmyadmin_url'),
        ]);
    }

    /**
     * Unduh arsip .zip yang diunggah mahasiswa untuk proyek ini (hanya admin, lewat middleware 'admin').
     */
    public function downloadZip(Request $request, Project $project): StreamedResponse
    {
        abort_unless($project->source_type === 'zip' && $this->isStoredUpload($project->zip_path), 404);

        $project->recordLog('zip_download', 'info', 'Admin mengunduh arsip .zip proyek untuk ditinjau.', null, $request->user()->id);

        return $this->streamZip($project->zip_path, $project->subdomain);
    }

    /**
     * Unduh arsip .zip dari pengajuan upload ulang.
     */
    public function downloadUpdateZip(Request $request, Project $project, ProjectUpdateRequest $updateRequest): StreamedResponse
    {
        abort_unless($updateRequest->project_id === $project->id, 404);
        abort_unless($updateRequest->source_type === 'zip' && $this->isStoredUpload($updateRequest->zip_path), 404);

        $project->recordLog('zip_download', 'info', 'Admin mengunduh arsip .zip pengajuan upload ulang untuk ditinjau.', null, $request->user()->id);

        return $this->streamZip($updateRequest->zip_path, $project->subdomain.'-upload-ulang-'.$updateRequest->id);
    }

    /**
     * @return array{type: string, git_url: ?string, git_branch: ?string, git_link: ?string, zip_report: ?array, zip_missing: bool}
     */
    private function buildSourceReview(ArchiveSecurityValidator $validator, ?string $type, ?string $zipPath, ?string $gitUrl, ?string $gitBranch): array
    {
        $isZip = $type === 'zip';
        $zipExists = $isZip && $this->isStoredUpload($zipPath);

        return [
            'type' => $isZip ? 'zip' : 'git',
            'git_url' => $isZip ? null : $gitUrl,
            'git_branch' => $isZip ? null : ($gitBranch ?: 'main'),
            'git_link' => $isZip ? null : $validator->gitBrowseUrl($gitUrl, $gitBranch),
            'zip_report' => $zipExists ? $validator->inspectZipContents(Storage::disk('local')->path($zipPath)) : null,
            'zip_missing' => $isZip && ! $zipExists,
        ];
    }

    private function isStoredUpload(?string $path): bool
    {
        return is_string($path)
            && str_starts_with($path, 'project-uploads/')
            && ! str_contains($path, '..')
            && Storage::disk('local')->exists($path);
    }

    private function streamZip(string $path, string $baseName): StreamedResponse
    {
        return Storage::disk('local')->download($path, Str::slug($baseName).'.zip', [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, Project $project): RedirectResponse
    {
        if (! $this->approveProject($project, $request->user()->id)) {
            return back()->with('error', 'Hanya proyek berstatus Menunggu Persetujuan atau Ditolak yang dapat di-approve.');
        }

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Proyek disetujui! Status berubah menjadi Queued dan diproses di Queue Worker.');
    }

    private function approveProject(Project $project, int $adminId): bool
    {
        if (! in_array($project->status, [ProjectStatus::PendingApproval, ProjectStatus::Rejected], true)) {
            return false;
        }

        if ($project->account_type === 'umum' && ! $project->paymentOrder()->where('status', 'paid')->exists()) {
            return false;
        }

        $project->update([
            'status' => ProjectStatus::Queued,
            'approved_by' => $adminId,
            'approved_at' => now(),
            'rejection_reason' => null,
            'last_error' => null,
        ]);

        $project->recordLog('approve', 'info', 'Pengajuan disetujui admin. Tugas dikirim ke Queue Worker.', null, $adminId);
        ProvisionProjectJob::dispatch($project->id, $adminId);

        return true;
    }

    public function reject(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar mahasiswa bisa memperbaiki pengajuan.',
        ]);

        $this->rejectProject($project, $data['rejection_reason'], $request->user()->id);

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Pengajuan ditolak dan catatan dikembalikan ke mahasiswa.');
    }

    private function rejectProject(Project $project, string $reason, int $adminId): void
    {
        $project->update([
            'status' => ProjectStatus::Rejected,
            'rejection_reason' => $reason,
        ]);

        $project->recordLog('reject', 'info', 'Pengajuan ditolak admin: '.$reason, null, $adminId);
    }

    public function approveUpdate(Request $request, Project $project, ProjectUpdateRequest $updateRequest): RedirectResponse
    {
        abort_unless($updateRequest->project_id === $project->id, 404);

        if (! $updateRequest->isPending()) {
            return back()->with('error', 'Pengajuan upload ulang ini sudah diproses sebelumnya.');
        }

        if (! $project->canStudentRedeploy()) {
            return back()->with('error', 'Situs sedang diproses atau belum stabil. Selesaikan prosesnya dahulu sebelum menyetujui upload ulang.');
        }

        // Ganti sumber kode proyek dengan versi yang diajukan, lalu hapus zip lama.
        if ($project->zip_path && $project->zip_path !== $updateRequest->zip_path && Storage::disk('local')->exists($project->zip_path)) {
            Storage::disk('local')->delete($project->zip_path);
        }

        $isZip = $updateRequest->source_type === 'zip';

        $project->update([
            'source_type' => $updateRequest->source_type,
            'zip_path' => $isZip ? $updateRequest->zip_path : null,
            'git_url' => $isZip ? null : $updateRequest->git_url,
            'git_branch' => $isZip ? ($project->git_branch ?: 'main') : ($updateRequest->git_branch ?: $project->git_branch),
            'start_command' => $updateRequest->start_command ?: $project->start_command,
            'status' => ProjectStatus::Queued,
            'last_error' => null,
        ]);

        $updateRequest->update([
            'status' => ProjectUpdateRequest::APPROVED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $project->recordLog('update_approve', 'info', 'Upload ulang disetujui admin. Re-deploy dikirim ke Queue Worker.', null, $request->user()->id);
        RedeployProjectJob::dispatch($project->id, $request->user()->id);

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Upload ulang disetujui. Re-deploy masuk ke Queue Worker.');
    }

    public function rejectUpdate(Request $request, Project $project, ProjectUpdateRequest $updateRequest): RedirectResponse
    {
        abort_unless($updateRequest->project_id === $project->id, 404);

        if (! $updateRequest->isPending()) {
            return back()->with('error', 'Pengajuan upload ulang ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar mahasiswa tahu apa yang perlu diperbaiki.',
        ]);

        if ($updateRequest->zip_path && Storage::disk('local')->exists($updateRequest->zip_path)) {
            Storage::disk('local')->delete($updateRequest->zip_path);
        }

        $updateRequest->update([
            'status' => ProjectUpdateRequest::REJECTED,
            'rejection_reason' => $data['rejection_reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'zip_path' => null,
        ]);

        $project->recordLog('update_reject', 'info', 'Upload ulang ditolak admin: '.$data['rejection_reason'], null, $request->user()->id);

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Upload ulang ditolak. Situs tetap berjalan dengan versi saat ini.');
    }

    public function retry(Request $request, Project $project): RedirectResponse
    {
        if ($project->status !== ProjectStatus::Failed) {
            return back()->with('error', 'Retry hanya tersedia untuk proyek yang gagal.');
        }

        $project->update([
            'status' => ProjectStatus::Queued,
            'last_error' => null,
        ]);

        if ($project->deployed_at !== null) {
            $project->recordLog('redeploy', 'info', 'Admin memicu ulang re-deploy proyek gagal.', null, $request->user()->id);
            RedeployProjectJob::dispatch($project->id, $request->user()->id);
        } else {
            $project->recordLog('provision', 'info', 'Admin memicu ulang provisioning proyek gagal.', null, $request->user()->id);
            ProvisionProjectJob::dispatch($project->id, $request->user()->id);
        }

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Proyek dimasukkan kembali ke Queue Worker.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        if (! $this->deleteProject($project, $request->user()->id)) {
            return back()->with('error', 'Proyek sedang diproses atau dihapus. Tunggu hingga proses selesai.');
        }

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Proses penghapusan situs, folder, dan database di VM 2 sedang dijalankan.');
    }

    private function deleteProject(Project $project, int $adminId): bool
    {
        if (in_array($project->status, [ProjectStatus::Deleting, ProjectStatus::Provisioning], true)) {
            return false;
        }

        $project->update([
            'status' => ProjectStatus::Deleting,
        ]);

        $project->recordLog('delete', 'info', 'Admin menghapus proyek. Membersihkan site, folder, dan database di VM 2.', null, $adminId);
        DeleteProjectJob::dispatch($project->id, $adminId);

        return true;
    }

    /**
     * Aksi massal dari daftar proyek: approve, tolak (dengan alasan), atau hapus.
     * Proyek yang tidak memenuhi syarat dilewati dan dilaporkan.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'rejection_reason' => ['nullable', 'required_if:action,reject', 'string', 'min:5', 'max:1000'],
        ], [
            'ids.required' => 'Pilih minimal satu proyek.',
            'ids.min' => 'Pilih minimal satu proyek.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi untuk menolak proyek terpilih.',
        ]);

        $adminId = $request->user()->id;
        $done = 0;
        $skipped = [];

        foreach (Project::whereIn('id', $data['ids'])->get() as $project) {
            $ok = false;
            if ($data['action'] === 'approve') {
                $ok = $this->approveProject($project, $adminId);
            } elseif ($data['action'] === 'delete') {
                $ok = $this->deleteProject($project, $adminId);
            } elseif ($project->status === ProjectStatus::PendingApproval) {
                $this->rejectProject($project, $data['rejection_reason'], $adminId);
                $ok = true;
            }

            if ($ok) {
                $done++;
            } else {
                $skipped[] = $project->subdomain.' ('.$project->status->label().')';
            }
        }

        $label = ['approve' => 'proyek disetujui', 'reject' => 'proyek ditolak', 'delete' => 'proyek dalam proses penghapusan'][$data['action']];
        $redirect = back()->with($done ? 'success' : 'error', "{$done} {$label}".($skipped ? ', '.count($skipped).' dilewati karena statusnya tidak sesuai.' : '.'));

        return $skipped ? $redirect->with('import_problems', $skipped) : $redirect;
    }
}
