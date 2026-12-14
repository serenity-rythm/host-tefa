<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Password - TEFA JOSS PBL Hosting')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan reset password untuk akun TEFA JOSS PBL Hosting Anda.')
            ->action('Atur Password Baru', $this->resetUrl($notifiable))
            ->line("Tautan ini berlaku selama {$minutes} menit.")
            ->line('Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak berubah.')
            ->salutation('TEFA JOSS - Teaching Factory TRKJ');
    }
}
