<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationOtpNotification extends Notification
{
    public function __construct(public readonly string $code, private readonly int $ttlMinutes = 10) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode Verifikasi TEFA JOSS: '.$this->code)
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Gunakan kode berikut untuk memverifikasi email Anda:')
            ->line('**'.$this->code.'**')
            ->line("Kode berlaku {$this->ttlMinutes} menit. Jangan bagikan kode ini kepada siapa pun.")
            ->line('Jika Anda tidak merasa mendaftar, abaikan email ini.')
            ->salutation('TEFA JOSS - Teaching Factory TRKJ');
    }
}
