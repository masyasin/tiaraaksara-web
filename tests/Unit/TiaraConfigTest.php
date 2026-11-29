<?php

declare(strict_types=1);

it('mendaftarkan enam unit dengan slug yang stabil', function (): void {
    $units = config('tiara.units');

    expect($units)->toBeArray()->toHaveCount(6);
    expect(array_keys($units))->toBe(['tkq', 'tkit', 'sdit', 'smpit', 'smkit', 'pesantren']);
});

it('membatasi host pendaftaran SPMB lewat allowlist', function (): void {
    $hosts = config('tiara.spmb.allowed_hosts');

    expect($hosts)->toBeArray();
    expect($hosts)->not->toBeEmpty();
});
