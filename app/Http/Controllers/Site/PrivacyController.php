<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Models\SiteSetting as Setting;
use Illuminate\Support\Carbon;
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

        return view('site.privacy', [
            'body' => (string) Setting::get(Setting::PRIVACY_BODY, ''),
            'updatedAt' => is_string($updatedAt) && $updatedAt !== ''
                ? Carbon::parse($updatedAt)->locale('id')->translatedFormat('j F Y')
                : null,
        ]);
    }
}
