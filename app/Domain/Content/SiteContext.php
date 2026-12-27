<?php

declare(strict_types=1);

namespace App\Domain\Content;

use InvalidArgumentException;

/**
 * Konteks halaman yang sedang dilayani: portal yayasan atau salah satu
 * jenjang, dikenali dari segmen pertama alamat (`/sd`, ADR-009). Sumber daftar
 * unit: config/tiara.php.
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

    /** Alamat publik sebuah jenjang, tanpa garis miring. */
    public static function pathFor(string $slug): string
    {
        return (string) config('tiara.units.'.$slug.'.path', $slug);
    }

    /** Bernaung di yayasan lain (config `tiara.units.*.affiliated`). */
    public static function isAffiliated(string $slug): bool
    {
        return (bool) config('tiara.units.'.$slug.'.affiliated', false);
    }

    /** Slug jenjang pemilik alamat publik; `null` bila bukan alamat jenjang. */
    public static function slugForPath(string $path): ?string
    {
        foreach ((array) config('tiara.units') as $slug => $unit) {
            if (self::pathFor((string) $slug) === $path) {
                return (string) $slug;
            }
        }

        return null;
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
