<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GitHubActionsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;
use UnexpectedValueException;

class GitHubActionsController extends Controller
{
    public function index(GitHubActionsService $actions): View
    {
        $runs = [];
        $error = null;
        $configured = $actions->configured();
        $repository = 'configured repository';
        $workflow = 'configured workflow';
        $ref = 'configured ref';

        try {
            $repository = $actions->repositoryName();
            $workflow = $actions->workflowName();
            $ref = $actions->ref();

            if ($configured) {
                $runs = $actions->recentRuns();
            }
        } catch (ConnectionException|RequestException|InvalidArgumentException|LogicException|UnexpectedValueException $exception) {
            report($exception);
            $error = $this->errorMessage($exception);
        }

        return view('admin.actions.index', [
            'configured' => $configured,
            'repository' => $repository,
            'workflow' => $workflow,
            'ref' => $ref,
            'runs' => $runs,
            'error' => $error,
        ]);
    }

    public function dispatch(GitHubActionsService $actions): RedirectResponse
    {
        if (! $actions->configured()) {
            return redirect()->route('admin.actions.index')
                ->with('error', 'GitHub Actions belum dikonfigurasi. Isi GITHUB_ACTIONS_TOKEN di environment server.');
        }

        try {
            $actions->dispatch();
        } catch (ConnectionException|RequestException|InvalidArgumentException|LogicException $exception) {
            report($exception);

            return redirect()->route('admin.actions.index')
                ->with('error', $this->errorMessage($exception));
        }

        return redirect()->route('admin.actions.index')
            ->with('success', 'Workflow build berhasil dikirim ke GitHub Actions.');
    }

    private function errorMessage(
        ConnectionException|RequestException|InvalidArgumentException|LogicException|UnexpectedValueException $exception
    ): string {
        if ($exception instanceof RequestException) {
            $status = $exception->response->status();

            if (in_array($status, [401, 403], true)) {
                return 'GitHub menolak permintaan. Periksa token dan permission Actions pada repository.';
            }

            if ($status === 404) {
                return 'Workflow atau repository tidak ditemukan. Periksa konfigurasi GitHub Actions.';
            }
        }

        if ($exception instanceof InvalidArgumentException || $exception instanceof LogicException) {
            return 'Konfigurasi GitHub Actions tidak valid. Periksa konfigurasi server.';
        }

        if ($exception instanceof UnexpectedValueException) {
            return 'Respons daftar workflow dari GitHub tidak sesuai format yang diharapkan.';
        }

        return 'Tidak dapat menghubungi GitHub Actions. Coba lagi nanti.';
    }
}
