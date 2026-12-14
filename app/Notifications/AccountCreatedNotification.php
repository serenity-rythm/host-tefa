<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountCreatedNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun TEFA JOSS PBL Hosting Anda Sudah Dibuat')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Admin Lab PBL telah membuatkan akun untuk Anda di portal hosting proyek PBL.')
            ->line('Email login Anda: '.$notifiable->email)
            ->line('Password awal diberikan langsung oleh admin. Anda juga dapat membuat password sendiri lewat tautan "Lupa password?" di halaman login.')
            ->action('Buka Halaman Login', route('login'))
            ->salutation('TEFA JOSS - Teaching Factory TRKJ');
    }
}
