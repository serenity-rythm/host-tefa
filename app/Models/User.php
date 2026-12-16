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
#[Hidden(['password', 'remember_token', 'otp_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    /** Nilai 'student' dipertahankan di database; tampilannya "Mahasiswa". */
    public const ROLE_STUDENT = 'student';

    public const ROLE_USER = 'user';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_STUDENT => 'Mahasiswa',
        self::ROLE_USER => 'User',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_sent_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Hanya admin dan mahasiswa yang boleh mengajukan hosting PBL. */
    public function canSubmitHosting(): bool
    {
        return $this->isAdmin() || $this->isStudent();
    }

    /** Peran awal untuk pendaftar baru berdasarkan domain emailnya. */
    public static function roleForEmail(string $email): string
    {
        $host = strtolower(substr(strrchr($email, '@') ?: '', 1));

        foreach ((array) config('hosting.mahasiswa_email_domains', []) as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return self::ROLE_STUDENT;
            }
        }

        return self::ROLE_USER;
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
