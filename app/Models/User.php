<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;

#[Fillable(['name', 'email', 'password', 'role', 'nim_or_nidn', 'phone', 'group_default'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Mahasiswa dibatasi jumlah pengajuan hosting per akun (admin tidak dibatasi).
     * Proyek yang dihapus admin (soft delete) tidak dihitung, sehingga kuota kembali.
     */
    public function hasReachedProjectLimit(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        return $this->projects()->count() >= max(1, (int) config('hosting.max_requests_per_account', 1));
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
