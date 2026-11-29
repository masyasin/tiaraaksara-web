<?php

declare(strict_types=1);

namespace App\Domain\Content;

use InvalidArgumentException;

/**
 * Konteks host yang sedang dilayani: portal yayasan (apex) atau salah satu
 * unit (subdomain). Sumber daftar unit: config/tiara.php sampai tabel `units`
 * tersedia pada T-006.
 */
final readonly class SiteContext
{
    public const PORTAL = 'portal';

    public const UNIT = 'unit';

    private function __construct(
        public string $type,
        public ?string $unit,
        public string $name,
    ) {}

    public static function portal(): self
    {
        return new self(
            self::PORTAL,
            null,
            (string) config('app.name', 'Tiara Aksara'),
        );
    }

    public static function unit(string $slug): self
    {
        $units = config('tiara.units');

        if (! is_array($units) || ! isset($units[$slug]) || ! is_array($units[$slug])) {
            throw new InvalidArgumentException("Unit [{$slug}] tidak dikenal.");
        }

        $name = $units[$slug]['name'] ?? null;

        return new self(
            self::UNIT,
            $slug,
            is_string($name) ? $name : strtoupper($slug),
        );
    }

    public function isPortal(): bool
    {
        return $this->type === self::PORTAL;
    }

    public function isUnit(): bool
    {
        return $this->type === self::UNIT;
    }
}
