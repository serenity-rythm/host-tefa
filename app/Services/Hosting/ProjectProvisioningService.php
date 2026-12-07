<?php

namespace App\Services\Hosting;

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
        private readonly AaPanelClient $aaPanel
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
            $dbName = $project->needs_database
                ? Str::limit('pbl_' . Str::slug($project->subdomain, '_'), 32, '')
                : null;
            $dbPass = $project->needs_database ? Str::password(16, symbols: false) : null;

            if (config('hosting.driver', 'mock') === 'mock') {
                $project->update([
                    'aapanel_site_id' => 'mock-' . $project->id,
                    'remote_path' => $sitePath,
                    'app_port' => 80,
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

            $existingSiteId = $project->aapanel_site_id ?: $this->findSiteIdByDomain($domain);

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
                    'app_port' => 80,
                    'db_name' => $dbName,
                    'db_username' => $dbName,
                    'db_password' => $dbPass,
                ]);
            } else {
                $siteId = $existingSiteId;
                $project->update([
                    'aapanel_site_id' => (string) $siteId,
                    'remote_path' => $sitePath,
                    'app_port' => 80,
                ]);
            }

            if ($stackValue === 'laravel' && $siteId) {
                $this->setLaravelPublicRunPath($siteId);
            }

            $this->deploySourceToAaPanel($project, $sitePath);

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
                'Provisioning gagal: ' . $e->getMessage(),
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
                'Redeploy gagal: ' . $e->getMessage(),
                null,
                $triggeredBy
            );

            throw $e;
        }
    }

    public function delete(Project $project, ?int $triggeredBy = null): void
    {
        if (config('hosting.driver', 'mock') !== 'mock' && $project->aapanel_site_id) {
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

        $project->delete();
    }

    private function deploySourceToAaPanel(Project $project, string $sitePath): void
    {
        $tempZip = null;

        try {
            if ($project->source_type === 'zip' && $project->zip_path) {
                $localZip = Storage::disk('local')->path($project->zip_path);

                if (! file_exists($localZip)) {
                    throw new RuntimeException('File ZIP proyek tidak ditemukan di storage lokal.');
                }
            } elseif ($project->source_type === 'git' && $project->git_url) {
                $branch = $project->git_branch ?: 'main';
                $repoUrl = preg_replace('/\.git$/', '', rtrim($project->git_url, '/'));
                $archiveUrl = "{$repoUrl}/archive/refs/heads/{$branch}.zip";

                $stagingDir = storage_path('app/staging');
                File::ensureDirectoryExists($stagingDir);

                $tempZip = "{$stagingDir}/" . Str::uuid() . '.zip';
                $response = Http::timeout(60)->get($archiveUrl);

                if (! $response->successful()) {
                    throw new RuntimeException("Gagal mengunduh archive repository ({$archiveUrl}).");
                }

                file_put_contents($tempZip, $response->body());
                $localZip = $tempZip;
            } else {
                return;
            }

            $remoteZipName = 'deploy_' . time() . '.zip';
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