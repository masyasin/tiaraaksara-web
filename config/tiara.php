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
    */

    'units' => [
        'tkq' => ['name' => 'TKQ'],
        'tkit' => ['name' => 'TKIT'],
        'sdit' => ['name' => 'SDIT'],
        'smpit' => ['name' => 'SMPIT'],
        'smkit' => ['name' => 'SMKIT'],
        'pesantren' => ['name' => 'Pesantren'],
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
        'store' => env('TIARA_PAGE_CACHE_STORE', 'file'),
        'ttl' => (int) env('TIARA_PAGE_CACHE_TTL', 120),
        'prefix' => env('TIARA_PAGE_CACHE_PREFIX', 'page'),
    ],

];
