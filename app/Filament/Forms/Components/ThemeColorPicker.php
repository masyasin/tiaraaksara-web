<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\ColorPicker;

/**
 * Pemilih warna tema unit dengan peringatan kontras WCAG (07 §2.3, T-015).
 *
 * Warna brand dipakai untuk teks kecil dan tombol di atas `--paper`, jadi
 * rasio kontras < 4,5:1 diperingatkan langsung di form. Nilainya tidak
 * ditolak: yayasan boleh memilih warna dekoratif, tetapi harus sadar
 * konsekuensinya (mis. TKIT memakai `#C54F35`, bukan `#D6563A`).
 */
final class ThemeColorPicker extends ColorPicker
{
    public const MIN_CONTRAST = 4.5;

    protected string $contrastBackground = '#FFFFFF';

    protected function setUp(): void
    {
        parent::setUp();

        $this->live(onBlur: true);
        $this->hint(function (?string $state): ?string {
            $hex = $state ?? '';

            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) !== 1) {
                return null;
            }

            $ratio = self::contrastRatio($hex, $this->contrastBackground);

            return $ratio < self::MIN_CONTRAST
                ? sprintf('Kontras %.1f:1 — di bawah 4,5:1, jangan pakai untuk teks kecil.', $ratio)
                : sprintf('Kontras %.1f:1 — lolos WCAG AA.', $ratio);
        });
    }

    public function contrastBackground(string $hex): static
    {
        $this->contrastBackground = $hex;

        return $this;
    }

    /**
     * Rasio kontras WCAG 2.x antara dua warna hex `#RRGGBB`.
     */
    public static function contrastRatio(string $foreground, string $background): float
    {
        $light = self::relativeLuminance($foreground);
        $dark = self::relativeLuminance($background);
        $lighter = max($light, $dark);
        $darker = min($light, $dark);

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    public static function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return 0.0;
        }

        $channels = [];

        foreach ([0, 2, 4] as $offset) {
            $value = hexdec(substr($hex, $offset, 2)) / 255;
            $channels[] = $value <= 0.03928
                ? $value / 12.92
                : (($value + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
