<?php

declare(strict_types=1);

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar bawaan panel tanpa permintaan ke host luar (SEC-002/SEC-021).
 *
 * Filament secara bawaan memakai `ui-avatars.com`, yang diblokir CSP admin
 * (`img-src 'self' data: blob:`). Provider ini membuat SVG inisial sebagai
 * data URI sehingga tetap aman di CSP ketat dan tidak membocorkan nama
 * pengguna ke pihak ketiga.
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    private const BACKGROUND = '#0D3A2D';

    public function get(Model|Authenticatable $record): string
    {
        $initials = $this->initials(Filament::getNameForDefaultAvatar($record));

        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96" role="img" aria-label="{$initials}">
              <rect width="96" height="96" fill="{$this->background()}"/>
              <text x="48" y="48" fill="#FFFFFF" font-family="system-ui, -apple-system, Segoe UI, sans-serif" font-size="38" font-weight="600" text-anchor="middle" dominant-baseline="central">{$initials}</text>
            </svg>
            SVG;

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }

    private function background(): string
    {
        $hex = (string) config('tiara.avatar.background', self::BACKGROUND);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) === 1 ? $hex : self::BACKGROUND;
    }

    /**
     * Inisial maksimal dua huruf dari nama tampilan.
     */
    private function initials(string $name): string
    {
        $letters = '';

        foreach (preg_split('/\s+/u', trim($name)) ?: [] as $segment) {
            $segment = preg_replace('/^[^\p{L}\p{N}]+/u', '', $segment) ?? '';
            $segment = preg_replace('/[^\p{L}\p{N}]+$/u', '', $segment) ?? '';

            if ($segment === '') {
                continue;
            }

            $letters .= mb_strtoupper(mb_substr($segment, 0, 1));

            if (mb_strlen($letters) >= 2) {
                break;
            }
        }

        if ($letters === '') {
            return '?';
        }

        return htmlspecialchars($letters, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
