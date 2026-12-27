<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Domain
    |--------------------------------------------------------------------------
    | Basis domain untuk staging & produksi. Semua rute situs memakai
    | Route::domain() dari nilai ini (03 §5) — tidak ada host yang di-hardcode.
    */

    'domain' => env('TIARA_DOMAIN', 'tiaraaksara.sch.id'),

    /*
    |--------------------------------------------------------------------------
    | Unit
    |--------------------------------------------------------------------------
    | Urutan tampil di portal mengikuti urutan di sini.
    | Sumber data nama & konten unit: tabel `units` setelah T-006/T-011.
    | Kunci = slug internal (database, statistik, parameter SPMB); `path` =
    | alamat publik di domain utama, mis. tiaraaksara.sch.id/sd (ADR-009).
    | `affiliated` = didirikan orang yang sama tetapi bernaung di yayasan lain:
    | halamannya tetap ada di sini, namun tidak dihitung sebagai jenjang dan
    | tidak masuk daftar milik yayasan (kepala sekolah, SPMB, menu jenjang).
    */

    'units' => [
        'tkq' => ['name' => 'TKQ', 'path' => 'tkq'],
        'tkit' => ['name' => 'TKIT', 'path' => 'tk'],
        'sdit' => ['name' => 'SDIT', 'path' => 'sd'],
        'smpit' => ['name' => 'SMPIT', 'path' => 'smp'],
        'smkit' => ['name' => 'SMKIT', 'path' => 'smk'],
        'pesantren' => ['name' => 'Pesantren', 'path' => 'daarel-allaamah', 'affiliated' => true],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pendaftaran (aplikasi SPMB terpisah, Q-03)
    |--------------------------------------------------------------------------
    | Situs ini tidak menyimpan data pendaftar; /daftar mengalihkan ke SPMB
    | dan hanya mencatat klik. Host tujuan wajib ada di `allowed_hosts`.
    */

    'spmb' => [
        'base_url' => env('SPMB_BASE_URL', 'https://spmb.tiaraaksara.sch.id/'),
        'unit_param' => env('SPMB_UNIT_PARAM', 'unit'),
        'allowed_hosts' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('SPMB_ALLOWED_HOSTS', 'spmb.tiaraaksara.sch.id')),
        ))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache halaman (file, tanpa Redis)
    |--------------------------------------------------------------------------
    */

    'cache' => [
        // Store 'page' terpisah dari store cache aplikasi default ('file',
        // lihat .env.example) — lihat config/cache.php.
        'store' => env('TIARA_PAGE_CACHE_STORE', 'page'),
        // 24 jam (08 §5 "TTL cache halaman").
        'ttl' => (int) env('TIARA_PAGE_CACHE_TTL', 1440),
        'prefix' => env('TIARA_PAGE_CACHE_PREFIX', 'page'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Berita (FR-004, 08 §5)
    |--------------------------------------------------------------------------
    */

    'news' => [
        'per_page' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pratinjau revisi (FR-023, SEC-026, 08 §7.3)
    |--------------------------------------------------------------------------
    | Token acak 32 byte; hash-nya (bukan token mentah) disimpan di cache
    | selama `ttl_minutes`. `noindex` dipasang di PreviewController.
    */

    'preview' => [
        'ttl_minutes' => (int) env('TIARA_PREVIEW_TTL_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Keamanan HTTP (09 §8)
    |--------------------------------------------------------------------------
    | Situs publik memakai CSP ketat ber-nonce. Panel admin memerlukan
    | 'unsafe-eval' selama Filament 5 belum berjalan di mode CSP-safe Livewire 4
    | (Q-11); saat `livewire.csp_safe` diaktifkan, 'unsafe-eval' otomatis hilang.
    | `enforce=false` mengirim Content-Security-Policy-Report-Only (SEC-023).
    */

    'security' => [
        // SEC-022: alamat penerima email peringatan keamanan. Kosong = tidak
        // ada email (audit & log tetap berjalan).
        'alert_email' => env('SECURITY_ALERT_EMAIL'),

        'request_id' => [
            'header' => 'X-Request-Id',
            'pattern' => '/^[A-Za-z0-9._-]{8,64}$/',
        ],

        'csp' => [
            'enforce' => (bool) env('CSP_ENFORCE', true),
            'report_uri' => '/csp-report',
            'admin_unsafe_eval' => (bool) env('CSP_ADMIN_UNSAFE_EVAL', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit (SEC-013, 09 §6)
    |--------------------------------------------------------------------------
    | `AUDIT_HASH_KEY` dipakai untuk HMAC IP dan identitas pada audit log.
    | Kunci ini tidak boleh sama dengan APP_KEY produksi dan disimpan di .env.
    */

    'audit' => [
        'hash_key' => env('AUDIT_HASH_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Avatar panel
    |--------------------------------------------------------------------------
    | Avatar dibuat lokal (SVG data URI) agar CSP admin tidak perlu membuka
    | host luar seperti ui-avatars.com. Warna latar mengikuti warna yayasan.
    */

    'avatar' => [
        'background' => env('TIARA_AVATAR_BACKGROUND', '#074B83'),
    ],

];
