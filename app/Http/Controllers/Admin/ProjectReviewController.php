<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Jobs\DeleteProjectJob;
use App\Jobs\ProvisionProjectJob;
use App\Jobs\RedeployProjectJob;
use App\Models\Project;
use App\Models\ProjectUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProjectReviewController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');

        $query = Project::with(['user', 'pendingUpdateRequest'])->latest();
        if ($statusFilter && ProjectStatus::tryFrom($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $projects = $query->paginate(15)->withQueryString();

        $counts = Project::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingUpdates = ProjectUpdateRequest::where('status', ProjectUpdateRequest::PENDING)->count();

        return view('admin.projects.index', [
            'projects' => $projects,
            'counts' => $counts,
            'pendingUpdates' => $pendingUpdates,
            'statusFilter' => $statusFilter,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function show(Project $project): View
    {
        $project->load(['user', 'approver', 'deploymentLogs.triggeredBy', 'updateRequests.reviewer']);

        return view('admin.projects.show', [
            'project' => $project,
            'pendingUpdate' => $project->updateRequests->firstWhere('status', ProjectUpdateRequest::PENDING),
            'phpmyadminUrl' => config('hosting.phpmyadmin_url'),
        ]);
    }

    public function approve(Request $request, Project $project): RedirectResponse
    {
        if (! in_array($project->status, [ProjectStatus::PendingApproval, ProjectStatus::Rejected], true)) {
            return back()->with('error', 'Hanya proyek berstatus Menunggu Persetujuan atau Ditolak yang dapat di-approve.');
        }

        $project->update([
            'status' => ProjectStatus::Queued,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
            'last_error' => null,
        ]);

        $project->recordLog('approve', 'info', 'Pengajuan disetujui admin. Tugas dikirim ke Queue Worker.', null, $request->user()->id);
        ProvisionProjectJob::dispatch($project->id, $request->user()->id);

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Proyek disetujui! Status berubah menjadi Queued dan diproses di Queue Worker.');
    }

    public function reject(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar mahasiswa bisa memperbaiki pengajuan.',
        ]);

        $project->update([
            'status' => ProjectStatus::Rejected,
            'rejection_reason' => $data['rejection_reason'],
        ]);

        $project->recordLog('reject', 'info', 'Pengajuan ditolak admin: '.$data['rejection_reason'], null, $request->user()->id);

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Pengajuan ditolak dan catatan dikembalikan ke mahasiswa.');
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
            'git_url' => $isZip ? $project->git_url : $updateRequest->git_url,
            'git_branch' => $isZip ? $project->git_branch : ($updateRequest->git_branch ?: $project->git_branch),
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
        $project->update([
            'status' => ProjectStatus::Deleting,
        ]);

        $project->recordLog('delete', 'info', 'Admin menghapus proyek. Membersihkan site, folder, dan database di VM 2.', null, $request->user()->id);
        DeleteProjectJob::dispatch($project->id, $request->user()->id);

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Proses penghapusan situs, folder, dan database di VM 2 sedang dijalankan.');
    }
}
