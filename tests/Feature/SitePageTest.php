<?php

declare(strict_types=1);

use Tests\TestCase;

it('menyajikan halaman situs publik', function (): void {
    /** @var TestCase $this Pest mengikat TestCase Laravel sebagai $this. */
    $this->disableVite();

    $response = $this->get('http://'.(string) config('tiara.domain').'/');

    $response->assertOk();
    $response->assertSee('id="site-root"', escape: false);
});
