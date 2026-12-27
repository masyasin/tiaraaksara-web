<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

// Teks panel dibaca admin sekolah: nomor aturan dan pasal dokumen pengembang tidak berarti bagi mereka.
const KODE_DOKUMEN = '/\b(SEC|BR|FR|NFR|ADR|UAT)-\d+|§|\bT-0\d{2}\b/u';

it('tidak menampilkan kode dokumen pengembang pada teks panel', function (): void {
    $temuan = [];

    foreach ([...File::allFiles(app_path('Filament')), ...File::allFiles(app_path('Domain'))] as $berkas) {
        foreach (token_get_all($berkas->getContents()) as $token) {
            // Komentar boleh merujuk dokumen; yang diperiksa hanya isi string.
            if (is_array($token)
                && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)
                && preg_match(KODE_DOKUMEN, $token[1]) === 1) {
                $temuan[] = $berkas->getRelativePathname().':'.$token[2];
            }
        }
    }

    foreach (File::allFiles(resource_path('views/filament')) as $berkas) {
        $tanpaKomentar = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $berkas->getContents());

        if (preg_match(KODE_DOKUMEN, $tanpaKomentar) === 1) {
            $temuan[] = $berkas->getRelativePathname();
        }
    }

    expect($temuan)->toBe([]);
});

it('menulis "authenticator" dengan benar di halaman kode verifikasi', function (): void {
    app()->setLocale('id');

    expect(__('filament-panels::auth/multi-factor/app/provider.login_form.code.label'))
        ->toBe('Masukkan kode 6 digit dari aplikasi authenticator')
        // Kunci lain tetap datang dari terjemahan bawaan Filament.
        ->and(__('filament-panels::auth/multi-factor/app/provider.login_form.code.messages.invalid'))
        ->toBe('Kode yang Anda masukkan tidak valid.');
});
