<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\GitHubActionsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;
use UnexpectedValueException;

class GitHubActionsController extends Controller
{
    public function index(Request $request, Project $project, GitHubActionsService $actions): View
    {
        $this->authorizeOwnership($request, $project);
        abort_unless($project->source_type === 'git', 404);

        $latestRun = null;
        $error = null;
        $configured = $actions->configured();

        if ($configured) {
            try {
                $latestRun = $actions->latestProjectRun($project->id);
            } catch (ConnectionException|RequestException|InvalidArgumentException|LogicException|UnexpectedValueException $exception) {
                report($exception);
                $error = $this->errorMessage($exception);
            }
        }

        return view('student.projects.actions', compact('project', 'configured', 'latestRun', 'error'));
    }

    public function dispatch(Request $request, Project $project, GitHubActionsService $actions): RedirectResponse
    {
        $this->authorizeOwnership($request, $project);
        abort_unless($project->source_type === 'git', 404);

        if (! $actions->configured()) {
            return redirect()->route('projects.actions.index', $project)
                ->with('error', 'GitHub Actions belum dikonfigurasi untuk layanan ini.');
        }

        try {
            $actions->dispatchProjectBuild($project);
        } catch (ConnectionException|RequestException|InvalidArgumentException|LogicException $exception) {
            report($exception);

            return redirect()->route('projects.actions.index', $project)
                ->with('error', $this->errorMessage($exception));
        }

        return redirect()->route('projects.actions.index', $project)
            ->with('success', 'Permintaan build dikirim. Artifact tersedia setelah workflow berhasil.');
    }

    public function artifact(Request $request, Project $project, GitHubActionsService $actions): RedirectResponse
    {
        $this->authorizeOwnership($request, $project);
        abort_unless($project->source_type === 'git', 404);

        try {
            return redirect()->away($actions->artifactDownloadUrl($project->id));
        } catch (ConnectionException|RequestException|InvalidArgumentException|LogicException|UnexpectedValueException $exception) {
            report($exception);

            return redirect()->route('projects.actions.index', $project)
                ->with('error', $this->errorMessage($exception));
        }
    }

    private function authorizeOwnership(Request $request, Project $project): void
    {
        abort_unless($request->user() && $project->user_id === $request->user()->id, 403);
    }

    private function errorMessage(
        ConnectionException|RequestException|InvalidArgumentException|LogicException|UnexpectedValueException $exception
    ): string {
        if ($exception instanceof RequestException) {
            $status = $exception->response->status();

            if (in_array($status, [401, 403], true)) {
                return 'GitHub menolak permintaan. Periksa token dan permission Actions pada repository platform.';
            }

            if ($status === 404) {
                return 'Resource GitHub Actions tidak ditemukan. Build atau artifact mungkin sudah tidak tersedia.';
            }
        }

        if ($exception instanceof InvalidArgumentException) {
            return 'Konfigurasi workflow atau repository/branch proyek tidak valid. Gunakan repository GitHub publik dan branch yang valid.';
        }

        if ($exception instanceof LogicException) {
            return 'Build belum tersedia atau konfigurasi GitHub Actions tidak lengkap.';
        }

        if ($exception instanceof UnexpectedValueException) {
            return 'Respons GitHub Actions tidak sesuai format yang diharapkan.';
        }

        return 'Tidak dapat menghubungi GitHub Actions. Coba lagi nanti.';
    }
}
