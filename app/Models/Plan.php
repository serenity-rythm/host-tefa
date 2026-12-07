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
        'php_version', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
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
