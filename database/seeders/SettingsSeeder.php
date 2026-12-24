<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Content\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Kunci pengaturan 08 §6 dengan nilai kontak dari situs saat ini (Q-05).
 * Semua baris global (`unit_id = NULL`); pengaturan per unit menyusul T-020.
 */
final class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $site = PrototypeData::site();
        /** @var array<string, mixed> $contact */
        $contact = is_array($site['contact'] ?? null) ? $site['contact'] : [];

        $socials = [];

        foreach (is_array($contact['socials'] ?? null) ? $contact['socials'] : [] as $social) {
            if (! is_array($social)) {
                continue;
            }

            $label = strtolower((string) ($social['label'] ?? ''));

            if ($label !== '') {
                $socials[$label] = (string) ($social['href'] ?? '');
            }
        }

        $settings = [
            'contact.yayasan' => (string) ($contact['yayasan'] ?? ''),
            'contact.phone' => (string) ($contact['phone'] ?? ''),
            'contact.whatsapp' => (string) ($contact['whatsapp'] ?? ''),
            'contact.email' => (string) ($contact['email'] ?? ''),
            'contact.address' => (string) ($contact['address'] ?? ''),
            'contact.maps_url' => (string) ($contact['maps'] ?? ''),
            'contact.hours' => (string) ($contact['hours'] ?? ''),
            'contact.brochure' => (string) ($contact['brochure'] ?? ''),
            'contact.socials' => $socials,
            'seo.default_title' => 'Tiara Aksara — Sekolah Islam di Tangerang',
            'seo.default_description' => 'Enam jenjang pendidikan Islam di Periuk, Kota Tangerang: TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara.',
            'ambulance.enabled' => false,
            'ambulance.phone' => (string) ($contact['whatsapp'] ?? ''),
            'ambulance.text' => 'Butuh bantuan darurat? Hubungi tim Tiara Aksara.',
            'spmb.base_url' => '',
            'spmb.allowed_hosts' => [],
            'spmb.closed_behavior' => 'whatsapp',
            'spmb.steps' => ['Isi formulir', 'Verifikasi berkas', 'Wawancara & daftar ulang'],
            'privacy.body' => 'Teks kebijakan privasi final disiapkan yayasan (T-029).',
            'privacy.updated_at' => now()->toDateString(),
            'content.four_eyes' => false,
            'analytics.provider' => '',
            'analytics.site_id' => '',
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['setting_key' => $key, 'unit_id' => null],
                ['value' => $value, 'updated_at' => now()],
            );
        }
    }
}
