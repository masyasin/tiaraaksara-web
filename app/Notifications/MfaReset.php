<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * 06 §7.5: pengguna diberi tahu saat MFA-nya direset oleh super_admin.
 */
final class MfaReset extends Notification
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
            ->subject('Autentikasi dua langkah Anda direset')
            ->line('Super Admin mereset autentikasi dua langkah (MFA) akun panel Anda.')
            ->line('Anda wajib menyiapkan ulang MFA saat login berikutnya. Jika ini bukan permintaan Anda, segera hubungi admin yayasan.')
            ->salutation('Tiara Aksara');
    }
}
