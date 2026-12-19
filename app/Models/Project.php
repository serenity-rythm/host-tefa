<?php

namespace App\Models;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'group_name',
    'team_members',
    'project_title',
    'project_name',
    'description',
    'subdomain',
    'semester',
    'stack',
    'php_version',
    'needs_database',
    'source_type',
    'zip_path',
    'git_url',
    'git_branch',
    'start_command',
    'status',
    'rejection_reason',
    'last_error',
    'approved_by',
    'approved_at',
    'deployed_at',
    'aapanel_site_id',
    'remote_path',
    'app_port',
    'db_name',
    'db_username',
    'db_password',
    'plan_id',
    'price',
    'billing_period',
    'payment_status',
    'account_type',
    'paid_at',
    'allowed_stacks',
    'allowed_php_versions',
    'allow_database',
    'max_databases',
])]
#[Hidden(['db_password'])]
class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (blank($project->semester)) {
                $project->semester = static::semesterFor();
            }
        });
    }

    /**
     * Label semester akademik untuk sebuah tanggal.
     * Ganjil = Agustus-Januari (Januari ikut Ganjil tahun sebelumnya), Genap = Februari-Juli.
     */
    public static function semesterFor(?Carbon $date = null): string
    {
        $date ??= Carbon::now();

        return match (true) {
            $date->month >= 8 => 'Ganjil '.$date->year,
            $date->month === 1 => 'Ganjil '.($date->year - 1),
            default => 'Genap '.$date->year,
        };
    }

    /**
     * Semester yang punya proyek (ditambah semester berjalan), terbaru lebih dulu.
     *
     * @return array<string, int> label => jumlah proyek
     */
    public static function semesterOptions(): array
    {
        $options = static::query()
            ->whereNotNull('semester')
            ->selectRaw('semester, count(*) as total')
            ->groupBy('semester')
            ->pluck('total', 'semester')
            ->all();

        $options[static::semesterFor()] ??= 0;

        // "Genap 2026" (Feb-Jul) lebih lama dari "Ganjil 2026" (Agu-Jan).
        $rank = static function (string $label): int {
            [$term, $year] = array_pad(explode(' ', $label, 2), 2, '0');

            return ((int) $year) * 2 + ($term === 'Ganjil' ? 1 : 0);
        };
        uksort($options, fn (string $a, string $b) => $rank($b) <=> $rank($a));

        return $options;
    }

    protected function casts(): array
    {
        return [
            'stack' => ProjectStack::class,
            'status' => ProjectStatus::class,
            'needs_database' => 'boolean',
            'approved_at' => 'datetime',
            'deployed_at' => 'datetime',
            'app_port' => 'integer',
            'db_password' => 'encrypted',
            'paid_at' => 'datetime',
            'allowed_stacks' => 'array',
            'allowed_php_versions' => 'array',
            'allow_database' => 'boolean',
            'max_databases' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function paymentOrder(): HasOne
    {
        return $this->hasOne(Order::class)->latestOfMany();
    }

    public function deploymentLogs(): HasMany
    {
        return $this->hasMany(DeploymentLog::class)->latest();
    }

    public function updateRequests(): HasMany
    {
        return $this->hasMany(ProjectUpdateRequest::class)->latest();
    }

    public function pendingUpdateRequest(): HasOne
    {
        return $this->hasOne(ProjectUpdateRequest::class)
            ->where('status', ProjectUpdateRequest::PENDING)
            ->latestOfMany();
    }

    public function fullDomain(): string
    {
        return $this->subdomain.'.'.config('hosting.base_domain');
    }

    public function siteUrl(): string
    {
        return 'https://'.$this->fullDomain();
    }

    public function serviceName(): string
    {
        return 'pbl-'.preg_replace('/[^a-z0-9-]+/', '-', $this->subdomain);
    }

    public function displayName(): string
    {
        return $this->project_name ?: ($this->project_title ?: 'Nama Proyek');
    }

    public function isEditableByStudent(): bool
    {
        return in_array($this->status, [
            ProjectStatus::PendingApproval,
            ProjectStatus::Rejected,
        ], true);
    }

    /**
     * Situs sudah pernah disetujui dan sedang stabil (aktif atau gagal deploy).
     * Dipakai untuk pengajuan perubahan layanan dan pengajuan upload ulang.
     */
    public function canStudentRedeploy(): bool
    {
        return $this->approved_at !== null
            && in_array($this->status, [ProjectStatus::Running, ProjectStatus::Failed], true);
    }

    /**
     * Mahasiswa hanya boleh mengajukan upload ulang bila situs stabil
     * dan belum ada pengajuan upload ulang lain yang menunggu admin.
     */
    public function canRequestUpdate(): bool
    {
        return $this->canStudentRedeploy() && ! $this->pendingUpdateRequest()->exists();
    }

    /**
     * File Manager hanya untuk proyek yang sudah disetujui, punya folder di server, dan sedang stabil
     * (tidak saat provisioning/dihapus). Pemilik dan admin dicek di controller.
     */
    public function canUseFileManager(): bool
    {
        return (bool) config('hosting.file_manager.enabled', true)
            && $this->approved_at !== null
            && filled($this->remote_path)
            && in_array($this->status, [ProjectStatus::Running, ProjectStatus::Failed], true);
    }

    public function recordLog(string $action, string $status, string $message, ?string $output = null, ?int $userId = null): DeploymentLog
    {
        return $this->deploymentLogs()->create([
            'triggered_by' => $userId,
            'action' => $action,
            'status' => $status,
            'message' => $message,
            'output' => $output,
        ]);
    }
}
