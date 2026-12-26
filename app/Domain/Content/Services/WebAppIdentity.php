<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Models\Unit;

/**
 * Identitas aplikasi terpasang (PWA, ADR-008). Seluruh situs satu alamat,
 * jadi manifest-nya satu (ADR-009); tag di `<head>` halaman jenjang tetap
 * memakai nama dan warna jenjangnya.
 */
final class WebAppIdentity
{
    /** Token `--night` (07 §2.2): bidang malam portal. */
    private const PORTAL_COLOR = '#0A3A5C';

    private const PORTAL_NAME = 'Tiara Aksara';

    /**
     * @return array{name: string, shortName: string, color: string}
     */
    public function for(?string $slug): array
    {
        $unit = $slug === null ? null : Unit::query()->where('slug', $slug)->first();

        if (! $unit instanceof Unit) {
            return ['name' => self::PORTAL_NAME, 'shortName' => self::PORTAL_NAME, 'color' => self::PORTAL_COLOR];
        }

        $theme = (array) $unit->theme;

        return [
            'name' => (string) $unit->name,
            'shortName' => (string) config('tiara.units.'.$slug.'.name', $unit->name),
            'color' => (string) ($theme['deep'] ?? self::PORTAL_COLOR),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        $identity = $this->for(null);

        return [
            'name' => $identity['name'],
            'short_name' => $identity['shortName'],
            'lang' => 'id',
            'id' => '/',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'theme_color' => $identity['color'],
            'background_color' => $identity['color'],
            'icons' => [
                self::icon('icon-192', 192, 'any'),
                self::icon('icon-512', 512, 'any'),
                self::icon('icon-maskable-512', 512, 'maskable'),
            ],
        ];
    }

    /**
     * @return array{src: string, sizes: string, type: string, purpose: string}
     */
    private static function icon(string $name, int $size, string $purpose): array
    {
        return ['src' => "/images/pwa/{$name}.png", 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose];
    }
}
