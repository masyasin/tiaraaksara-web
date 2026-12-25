<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Models\SiteSetting as Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Halaman privasi (FR-009). Isinya dari pengaturan `privacy.body`/
 * `privacy.updated_at` — teks yang disetujui yayasan (termasuk tautan
 * kebijakan aplikasi SPMB) diisi lewat T-029 (task Manusia), bukan task
 * ini. T-026 hanya membangun rute & tampilannya; `privacy.body` kosong
 * tetap sah (placeholder) sebelum T-029 selesai.
 */
final class PrivacyController
{
    public function __invoke(): View
    {
        $updatedAt = Setting::get(Setting::PRIVACY_UPDATED_AT);

        // Markdown dengan HTML mentah dibuang dan tautan `javascript:`/`data:`
        // ditolak (SEC-009), sehingga keluarannya aman dicetak apa adanya.
        $body = Str::markdown((string) Setting::get(Setting::PRIVACY_BODY, ''), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        return view('site.privacy', [
            'body' => new HtmlString(trim($body)),
            'updatedAt' => is_string($updatedAt) && $updatedAt !== ''
                ? Carbon::parse($updatedAt)->locale('id')->translatedFormat('j F Y')
                : null,
        ]);
    }
}
