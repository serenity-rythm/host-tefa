<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\RegistrationOtpNotification;

/**
 * Kode OTP 6 digit untuk verifikasi email. Kode disimpan sebagai hash HMAC, berlaku singkat,
 * dan dibatalkan setelah terlalu banyak salah input.
 */
class EmailOtp
{
    public const OK = 'ok';

    public const INVALID = 'invalid';

    public const EXPIRED = 'expired';

    public const LOCKED = 'locked';

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'otp_code' => $this->hash($code),
            'otp_expires_at' => now()->addMinutes((int) config('hosting.otp_ttl_minutes', 10)),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
        ])->save();

        $user->notify(new RegistrationOtpNotification($code, (int) config('hosting.otp_ttl_minutes', 10)));
    }

    /** Sisa detik sebelum kode baru boleh dikirim. */
    public function cooldown(User $user): int
    {
        if (! $user->otp_sent_at) {
            return 0;
        }

        $wait = (int) config('hosting.otp_resend_seconds', 60) - (int) $user->otp_sent_at->diffInSeconds(now(), true);

        return max(0, $wait);
    }

    /** @return self::OK|self::INVALID|self::EXPIRED|self::LOCKED */
    public function verify(User $user, string $code): string
    {
        if (! $user->otp_code || ! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return self::EXPIRED;
        }

        if ($user->otp_attempts >= (int) config('hosting.otp_max_attempts', 5)) {
            return self::LOCKED;
        }

        if (! hash_equals($user->otp_code, $this->hash($code))) {
            $user->forceFill(['otp_attempts' => $user->otp_attempts + 1])->save();

            return $user->otp_attempts >= (int) config('hosting.otp_max_attempts', 5) ? self::LOCKED : self::INVALID;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_attempts' => 0,
        ])->save();

        return self::OK;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
