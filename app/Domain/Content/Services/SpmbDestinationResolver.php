<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Enums\SpmbClosedBehavior;
use App\Domain\Content\Enums\SpmbStatus;
use App\Domain\Content\Models\SiteSetting;
use App\Models\Unit;

/**
 * Menentukan tujuan `/daftar` (05 §2.2, BR-001, BR-002, SEC-012): aplikasi
 * SPMB pada host allowlist, atau WhatsApp panitia bila unit ditutup dan
 * `spmb.closed_behavior = whatsapp`.
 */
final class SpmbDestinationResolver
{
    public function __construct(private readonly SpmbLinkBuilder $links) {}

    /**
     * @param  array<string, string>  $utm  Parameter UTM yang sudah lolos
     *                                      validasi (05 §2.2).
     * @return string|null `null` bila tidak ada tujuan yang aman; pemanggil
     *                     mengalihkan ke beranda portal.
     */
    public function resolve(?Unit $unit, string $src, array $utm): ?string
    {
        if ($unit !== null && $this->closedToWhatsapp($unit)) {
            return $this->whatsappUrl($unit);
        }

        return $this->links->build($unit, $src, $utm);
    }

    private function closedToWhatsapp(Unit $unit): bool
    {
        return $unit->getAttribute('spmb_status') === SpmbStatus::Closed->value
            && SiteSetting::get(SiteSetting::SPMB_CLOSED_BEHAVIOR, SpmbClosedBehavior::Whatsapp->value)
                === SpmbClosedBehavior::Whatsapp->value;
    }

    /**
     * Nomor unit, atau kontak global bila unit tidak punya (BR-002).
     */
    private function whatsappUrl(Unit $unit): ?string
    {
        $number = $this->normalizeNumber((string) $unit->getAttribute('whatsapp_e164'))
            ?? $this->normalizeNumber((string) SiteSetting::get(SiteSetting::CONTACT_WHATSAPP, ''));

        if ($number === null) {
            return null;
        }

        $message = "Assalamu'alaikum, saya ingin bertanya tentang pendaftaran ".(string) $unit->getAttribute('name').'.';

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /**
     * `wa.me` hanya menerima angka berawalan kode negara; nomor diisi bebas
     * di halaman Pengaturan.
     */
    private function normalizeNumber(string $raw): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/^\d{8,15}$/', $digits) === 1 ? $digits : null;
    }
}
