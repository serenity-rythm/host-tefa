<?php

namespace App\Services\Hosting;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use BackedEnum;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProjectProvisioningService
{
    public function __construct(
        private readonly AaPanelClient $aaPanel,
        private readonly ArchiveSecurityValidator $archiveValidator,
        private readonly LaravelDeployRunner $laravelDeploy,
    ) {}

    public function provision(Project $project, ?int $triggeredBy = null): void
    {
        try {
            $project->update([
                'status' => ProjectStatus::Provisioning,
                'last_error' => null,
            ]);

            $domain = $project->fullDomain();
            $wwwroot = rtrim((string) config('hosting.aapanel.wwwroot', '/www/wwwroot'), '/');
            $sitePath = "{$wwwroot}/{$domain}";
            $appPort = $this->allocatePort($project);

            $dbName = $project->needs_database
                ? ($project->db_name ?: Str::limit('pbl_'.Str::slug($project->subdomain, '_'), 32, ''))
                : null;
            $dbPass = $project->needs_database
                ? ($project->db_password ?: Str::password(16, symbols: false))
                : null;

            if (config('hosting.driver', 'mock') === 'mock') {
                $project->update([
                    'aapanel_site_id' => 'mock-'.$project->id,
                    'remote_path' => $sitePath,
                    'app_port' => $appPort,
                    'db_name' => $dbName,
                    'db_username' => $dbName,
                    'db_password' => $dbPass,
                    'status' => ProjectStatus::Running,
                    'deployed_at' => now(),
                ]);

                $project->recordLog(
                    'provision',
                    'success',
                    "Simulasi provisioning aaPanel selesai untuk {$domain}.",
                    null,
                    $triggeredBy
                );

                return;
            }

            $project->recordLog(
                'provision',
                'info',
                "Membuat website {$domain} melalui API aaPanel...",
                null,
                $triggeredBy
            );

            $stackValue = $project->stack instanceof BackedEnum
                ? (string) $project->stack->value
                : (string) $project->stack;

            $phpVersion = $stackValue === 'static'
                ? '00'
                : ($project->php_version ?: (string) config('hosting.aapanel.default_php_version', '84'));

            $existingSiteId = $this->findSiteIdByDomain($domain);

            // Bila sebelumnya site dibuat di subdomain lama (perubahan layanan), bersihkan site lama dahulu.
            if (! $existingSiteId && $project->aapanel_site_id && is_numeric($project->aapanel_site_id)) {
                $oldDomain = $project->remote_path ? basename($project->remote_path) : $domain;
                $this->aaPanel->deleteSite(
                    siteId: (int) $project->aapanel_site_id,
                    domain: $oldDomain,
                    deleteDatabase: ! $project->needs_database && (bool) $project->db_name
                );
                $project->update(['aapanel_site_id' => null]);
            }

            if (! $existingSiteId) {
                $result = $this->aaPanel->createSite(
                    domain: $domain,
                    path: $sitePath,
                    phpVersion: $phpVersion,
                    dbUser: $dbName,
                    dbPass: $dbPass
                );

                if (empty($result['siteStatus'])) {
                    throw new RuntimeException($result['msg'] ?? 'Gagal membuat site di aaPanel.');
                }

                $siteId = $result['siteId'] ?? $this->findSiteIdByDomain($domain);

                $project->update([
                    'aapanel_site_id' => $siteId ? (string) $siteId : null,
                    'remote_path' => $sitePath,
                    'app_port' => $appPort,
                    'db_name' => $dbName,
                    'db_username' => $dbName,
                    'db_password' => $dbPass,
                ]);
            } else {
                $siteId = $existingSiteId;
                $project->update([
                    'aapanel_site_id' => (string) $siteId,
                    'remote_path' => $sitePath,
                    'app_port' => $appPort,
                ]);
            }

            if ($stackValue === 'laravel' && $siteId) {
                $this->setLaravelPublicRunPath($siteId);
            }

            $this->deploySourceToAaPanel($project, $sitePath);

            if ($stackValue === 'laravel') {
                $this->laravelDeploy->run($project->refresh(), $triggeredBy);
            }

            $project->update([
                'status' => ProjectStatus::Running,
                'deployed_at' => now(),
            ]);

            $project->recordLog(
                'provision',
                'success',
                "Website {$domain} aktif di aaPanel.",
                null,
                $triggeredBy
            );
        } catch (Throwable $e) {
            $project->update([
                'status' => ProjectStatus::Failed,
                'last_error' => $e->getMessage(),
            ]);

            $project->recordLog(
                'provision',
                'error',
                'Provisioning gagal: '.$e->getMessage(),
                null,
                $triggeredBy
            );

            throw $e;
        }
    }

    public function redeploy(Project $project, ?int $triggeredBy = null): void
    {
        try {
            $project->update([
                'status' => ProjectStatus::Provisioning,
                'last_error' => null,
            ]);

            $domain = $project->fullDomain();
            $wwwroot = rtrim((string) config('hosting.aapanel.wwwroot', '/www/wwwroot'), '/');
            $sitePath = $project->remote_path ?: "{$wwwroot}/{$domain}";

            if (config('hosting.driver', 'mock') === 'mock') {
                $project->update([
                    'status' => ProjectStatus::Running,
                    'deployed_at' => now(),
                ]);

                $project->recordLog(
                    'redeploy',
                    'success',
                    "Simulasi redeploy aaPanel selesai untuk {$domain}.",
                    null,
                    $triggeredBy
                );

                return;
            }

            $project->recordLog(
                'redeploy',
                'info',
                "Mengunggah ulang source code ke {$sitePath} via API aaPanel...",
                null,
                $triggeredBy
            );

            $this->deploySourceToAaPanel($project, $sitePath);

            $stackValue = $project->stack instanceof BackedEnum ? (string) $project->stack->value : (string) $project->stack;
            if ($stackValue === 'laravel') {
                $this->laravelDeploy->run($project->refresh(), $triggeredBy);
            }

            $project->update([
                'remote_path' => $sitePath,
                'status' => ProjectStatus::Running,
                'deployed_at' => now(),
            ]);

            $project->recordLog(
                'redeploy',
                'success',
                'Redeploy selesai via API aaPanel.',
                null,
                $triggeredBy
            );
        } catch (Throwable $e) {
            $project->update([
                'status' => ProjectStatus::Failed,
                'last_error' => $e->getMessage(),
            ]);

            $project->recordLog(
                'redeploy',
                'error',
                'Redeploy gagal: '.$e->getMessage(),
                null,
                $triggeredBy
            );

            throw $e;
        }
    }

    public function delete(Project $project, ?int $triggeredBy = null): void
    {
        if (config('hosting.driver', 'mock') !== 'mock' && $project->aapanel_site_id && is_numeric($project->aapanel_site_id)) {
            $this->aaPanel->deleteSite(
                siteId: (int) $project->aapanel_site_id,
                domain: $project->fullDomain(),
                deleteDatabase: (bool) $project->db_name
            );
        }

        if ($project->zip_path && Storage::disk('local')->exists($project->zip_path)) {
            Storage::disk('local')->delete($project->zip_path);
        }

        // Bersihkan zip dari pengajuan upload ulang yang belum diputuskan.
        foreach ($project->updateRequests()->where('status', 'pending')->get() as $pending) {
            if ($pending->zip_path && Storage::disk('local')->exists($pending->zip_path)) {
                Storage::disk('local')->delete($pending->zip_path);
            }
            $pending->update(['status' => 'cancelled', 'zip_path' => null]);
        }

        $project->update([
            'app_port' => null,
            'aapanel_site_id' => null,
            'zip_path' => null,
        ]);

        $project->recordLog(
            'delete',
            'success',
            'Site, file arsip, dan resource proyek dibersihkan.',
            null,
            $triggeredBy
        );

        $project->delete();
    }

    private function allocatePort(Project $project): int
    {
        $stack = $project->stack instanceof ProjectStack
            ? $project->stack
            : ProjectStack::tryFrom((string) $project->stack);

        if ($stack === null || ! $stack->needsPort()) {
            return 80;
        }

        $start = $stack === ProjectStack::NodeJs
            ? (int) config('hosting.ports.node_start', 3100)
            : (int) config('hosting.ports.python_start', 8100);
        $end = $stack === ProjectStack::NodeJs
            ? (int) config('hosting.ports.node_end', 3999)
            : (int) config('hosting.ports.python_end', 8999);

        if ($project->app_port !== null && $project->app_port >= $start && $project->app_port <= $end) {
            return $project->app_port;
        }

        $usedPorts = Project::query()
            ->whereNotNull('app_port')
            ->whereBetween('app_port', [$start, $end])
            ->where('id', '!=', $project->id)
            ->pluck('app_port')
            ->all();

        $usedLookup = array_flip($usedPorts);
        for ($port = $start; $port <= $end; $port++) {
            if (! isset($usedLookup[$port])) {
                return $port;
            }
        }

        throw new RuntimeException("Tidak ada port tersedia pada rentang {$start}-{$end}.");
    }

    private function deploySourceToAaPanel(Project $project, string $sitePath): void
    {
        $tempZip = null;
        $maxZipKb = (int) config('hosting.max_zip_size_kb', 51200);

        try {
            if ($project->source_type === 'zip' && $project->zip_path) {
                $localZip = Storage::disk('local')->path($project->zip_path);

                if (! file_exists($localZip)) {
                    throw new RuntimeException('File ZIP proyek tidak ditemukan di storage lokal.');
                }

                $this->archiveValidator->validateZipFile($localZip, $maxZipKb);
            } elseif ($project->source_type === 'git' && $project->git_url) {
                $branch = $project->git_branch ?: 'main';
                $archiveUrl = $this->archiveValidator->buildGitArchiveUrl($project->git_url, $branch);

                $stagingDir = storage_path('app/staging');
                File::ensureDirectoryExists($stagingDir);

                $tempZip = "{$stagingDir}/".Str::uuid().'.zip';
                $response = Http::timeout(60)
                    ->withOptions([
                        'sink' => $tempZip,
                        'allow_redirects' => ['max' => 3, 'strict' => true, 'referer' => false, 'protocols' => ['https']],
                    ])
                    ->get($archiveUrl);

                if (! $response->successful()) {
                    throw new RuntimeException("Gagal mengunduh archive repository ({$archiveUrl}).");
                }

                $this->archiveValidator->validateZipFile($tempZip, $maxZipKb);
                $localZip = $tempZip;
            } else {
                return;
            }

            $remoteZipName = 'deploy_'.time().'.zip';
            $remoteZipPath = "{$sitePath}/{$remoteZipName}";

            $this->aaPanel->uploadFile($sitePath, $localZip, $remoteZipName);
            $this->aaPanel->unzipFile($remoteZipPath, $sitePath);
            $this->aaPanel->deleteFile($remoteZipPath);
        } finally {
            if ($tempZip && file_exists($tempZip)) {
                @unlink($tempZip);
            }
        }
    }

    private function findSiteIdByDomain(string $domain): ?string
    {
        $response = $this->aaPanel->post('/data?action=getData', [
            'table' => 'sites',
            'search' => $domain,
            'p' => 1,
            'limit' => 10,
            'type' => -1,
        ]);

        $sites = $response['data'] ?? $response['message']['data'] ?? [];
        $matched = collect($sites)->firstWhere('name', $domain);

        return isset($matched['id']) ? (string) $matched['id'] : null;
    }

    private function setLaravelPublicRunPath(int|string $siteId): void
    {
        $this->aaPanel->post('/site?action=SetSiteRunPath', [
            'id' => $siteId,
            'runPath' => '/public',
        ]);
    }
}
