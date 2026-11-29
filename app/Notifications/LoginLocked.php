<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LoginLocked extends Notification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun panel Tiara Aksara terkunci sementara')
            ->line('Ada 10 percobaan login gagal dalam satu jam terakhir untuk akun ini.')
            ->line('Akun dikunci selama 15 menit. Jika ini bukan Anda, segera ganti password dan periksa sesi aktif setelah bisa masuk.')
            ->salutation('Tiara Aksara');
    }
}
