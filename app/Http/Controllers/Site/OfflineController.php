<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Models\SiteSetting as Setting;
use Illuminate\View\View;

/**
 * `GET /luring` (ADR-008): disimpan service worker dan ditampilkan saat
 * halaman yang diminta tidak bisa dijangkau. Berdiri sendiri tanpa aset build.
 */
final class OfflineController
{
    public function __invoke(): View
    {
        $whatsapp = (string) preg_replace('/\D+/', '', (string) Setting::get(Setting::CONTACT_WHATSAPP, ''));

        return view('site.offline', [
            'yayasan' => (string) Setting::get(Setting::CONTACT_YAYASAN, 'Tiara Aksara'),
            'address' => (string) Setting::get(Setting::CONTACT_ADDRESS, ''),
            'phone' => (string) Setting::get(Setting::CONTACT_PHONE, ''),
            // Nomor lokal (08…) dibentuk ke format internasional yang diminta wa.me.
            'whatsapp' => (string) preg_replace('/^0/', '62', $whatsapp),
        ]);
    }
}
