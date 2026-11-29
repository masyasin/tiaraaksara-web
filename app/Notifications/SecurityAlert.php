<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email peringatan keamanan (SEC-022). Dikirim ke alamat pada
 * `tiara.security.alert_email`, bukan ke pengguna tertentu.
 */
final class SecurityAlert extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $event,
        public readonly array $context = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lines = [
            'Event: '.$this->event,
            'Waktu: '.now()->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB',
        ];

        foreach (['actor_id', 'entity_type', 'entity_id', 'unit_id'] as $key) {
            $value = $this->context[$key] ?? null;

            if ($value !== null) {
                $lines[] = ucfirst(str_replace('_', ' ', $key)).': '.$value;
            }
        }

        $message = (new MailMessage)
            ->subject('Peringatan keamanan Tiara Aksara: '.$this->event)
            ->line('Panel admin Tiara Aksara mencatat event keamanan berikut.');

        foreach ($lines as $line) {
            $message->line($line);
        }

        return $message
            ->line('Periksa Log aktivitas di panel admin untuk rincian lengkap.')
            ->salutation('Tiara Aksara');
    }
}
