<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Uji tidak boleh menulis ke `storage/app/public` milik aplikasi. `url`
     * disk asli dipertahankan agar URL foto sama seperti di aplikasi.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', (array) config('filesystems.disks.public'));
    }

    /**
     * Matikan integrasi Vite agar uji halaman tidak bergantung pada
     * public/build/manifest.json hasil `npm run build`.
     */
    public function disableVite(): void
    {
        $this->withoutVite();
    }
}
