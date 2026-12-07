<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'user_id',
    'source_type',
    'zip_path',
    'git_url',
    'git_branch',
    'start_command',
    'note',
    'status',
    'rejection_reason',
    'reviewed_by',
    'reviewed_at',
])]
class ProjectUpdateRequest extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING => 'Menunggu Persetujuan Admin',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function sourceSummary(): string
    {
        return $this->source_type === 'git'
            ? 'Git ('.($this->git_branch ?: 'main').'): '.$this->git_url
            : 'Arsip .zip baru';
    }
}
