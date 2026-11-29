<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Matikan integrasi Vite agar uji halaman tidak bergantung pada
     * public/build/manifest.json hasil `npm run build`.
     */
    public function disableVite(): void
    {
        $this->withoutVite();
    }
}
