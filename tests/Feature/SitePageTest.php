<?php

declare(strict_types=1);

use Tests\TestCase;

it('menyajikan halaman situs publik', function (): void {
    /** @var TestCase $this Pest mengikat TestCase Laravel sebagai $this. */
    $this->withoutVite();

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('id="site-root"', escape: false);
});
