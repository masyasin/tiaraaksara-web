<?php

declare(strict_types=1);

namespace App\Domain\Content\Enums;

/** Bentuk pengumuman di situs publik (04 §5.2 `announcements.type`). */
enum AnnouncementType: string
{
    case Popup = 'popup';
    case Ticker = 'ticker';

    public function label(): string
    {
        return match ($this) {
            self::Popup => 'Popup',
            self::Ticker => 'Teks berjalan',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
