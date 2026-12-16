<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'type', 'name', 'description', 'cpu_cores', 'ram_mb', 'disk_gb',
        'price_monthly', 'internal_price_monthly', 'proxmox_template_id',
        'php_version', 'is_active', 'sort', 'bandwidth_gb', 'websites_count',
        'databases_count', 'billing_period', 'internal_note',
        'allowed_stacks', 'allowed_php_versions', 'allow_database', 'max_databases',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'bandwidth_gb' => 'integer',
            'websites_count' => 'integer',
            'databases_count' => 'integer',
            'allowed_stacks' => 'array',
            'allowed_php_versions' => 'array',
            'allow_database' => 'boolean',
            'max_databases' => 'integer',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('price_monthly');
    }

    public function isVps(): bool
    {
        return $this->type === 'vps';
    }

    public function priceFor(?User $user = null): int
    {
        if ($user && $user->isInternal() && $this->internal_price_monthly !== null) {
            return $this->internal_price_monthly;
        }

        return $this->price_monthly;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
