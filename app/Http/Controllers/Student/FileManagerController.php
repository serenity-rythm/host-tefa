<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\Hosting\FileManager\FileManagerException;
use App\Services\Hosting\FileManager\ProjectFileManager;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * File Manager web per proyek. Tidak ada terminal/SSH/eksekusi perintah: hanya operasi file
 * di dalam root proyek, yang diturunkan dari data proyek di server (bukan dari request).
 */
class FileManagerController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        $this->authorizeProject($request, $project);

        return view('student.projects.files', [
            'project' => $project,
            'endpoints' => [
                'list' => route('projects.files.list', $project),
                'content' => route('projects.files.content', $project),
                'save' => route('projects.files.save', $project),
                'create' => route('projects.files.create', $project),
                'rename' => route('projects.files.rename', $project),
                'delete' => route('projects.files.delete', $project),
                'upload' => route('projects.files.upload', $project),
                'extract' => route('projects.files.extract', $project),
            ],
        ]);
    }

    public function list(Request $request, Project $project): JsonResponse
    {
        return $this->respond($request, $project, fn (ProjectFileManager $fm) => $fm->listing($request->query('path')));
    }

    public function content(Request $request, Project $project): JsonResponse
    {
        return $this->respond($request, $project, fn (ProjectFileManager $fm) => $fm->read($request->query('path')));
    }

    public function save(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:1024'],
            // Isi dikirim base64 agar tidak terpotong middleware TrimStrings / ConvertEmptyStringsToNull.
            'content_b64' => ['present', 'nullable', 'string'],
            'mtime' => ['nullable', 'integer'],
        ]);

        $content = base64_decode((string) ($data['content_b64'] ?? ''), true);
        if ($content === false) {
            return response()->json(['ok' => false, 'message' => 'Isi file tidak valid.'], 422);
        }

        return $this->respond($request, $project, fn (ProjectFileManager $fm) => $fm->save(
            $data['path'],
            $content,
            isset($data['mtime']) ? (int) $data['mtime'] : null,
        ));
    }

    public function create(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'path' => ['nullable', 'string', 'max:1024'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:file,dir'],
        ]);

        return $this->respond($request, $project, function (ProjectFileManager $fm) use ($data) {
            $fm->create($data['path'] ?? '', $data['name'], $data['type']);

            return ['message' => $data['type'] === 'dir' ? 'Folder dibuat.' : 'File dibuat.'];
        });
    }

    public function rename(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:1024'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return $this->respond($request, $project, function (ProjectFileManager $fm) use ($data) {
            $fm->rename($data['path'], $data['name']);

            return ['message' => 'Nama diubah.'];
        });
    }

    public function delete(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:1024'],
        ]);

        return $this->respond($request, $project, function (ProjectFileManager $fm) use ($data) {
            $fm->delete($data['path']);

            return ['message' => 'Dihapus.'];
        });
    }

    public function upload(Request $request, Project $project): JsonResponse
    {
        $request->validate([
            'path' => ['nullable', 'string', 'max:1024'],
            'file' => ['required', 'file'],
            'extract' => ['nullable', 'boolean'],
            'overwrite' => ['nullable', 'boolean'],
        ]);

        return $this->respond($request, $project, fn (ProjectFileManager $fm) => $fm->upload(
            $request->input('path', ''),
            $request->file('file'),
            $request->boolean('extract'),
            $request->boolean('overwrite'),
        ));
    }

    public function extract(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:1024'],
            'destination' => ['nullable', 'string', 'max:1024'],
        ]);

        return $this->respond($request, $project, function (ProjectFileManager $fm) use ($data) {
            // Tujuan bawaan: folder tempat zip berada.
            $dest = $data['destination'] ?? null;
            if ($dest === null || $dest === '') {
                $dest = dirname('/'.ltrim($data['path'], '/'));
            }

            return $fm->extractExisting($data['path'], $dest);
        });
    }

    // ------------------------------------------------------------------ helpers

    /** Hanya pemilik proyek (atau admin) dan hanya bila proyek sudah disetujui dan stabil. */
    private function authorizeProject(Request $request, Project $project): void
    {
        $user = $request->user();

        abort_unless($user && ($project->user_id === $user->id || $user->isAdmin()), 403);
        abort_unless(config('hosting.file_manager.enabled', true), 404);
        abort_unless(
            $project->canUseFileManager(),
            403,
            'File Manager tersedia setelah proyek disetujui dan aktif.'
        );
    }

    /** @param  Closure(ProjectFileManager): mixed  $operation */
    private function respond(Request $request, Project $project, Closure $operation): JsonResponse
    {
        $this->authorizeProject($request, $project);

        try {
            $result = $operation(ProjectFileManager::for($project, $request->user()->id));
        } catch (FileManagerException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], $e->status());
        } catch (Throwable $e) {
            Log::error('File Manager error', ['project' => $project->id, 'exception' => $e]);

            return response()->json(['ok' => false, 'message' => 'Terjadi kesalahan di server. Coba lagi atau hubungi admin.'], 500);
        }

        return response()->json(['ok' => true] + (array) $result);
    }
}
