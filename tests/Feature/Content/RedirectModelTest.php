<?php

declare(strict_types=1);

use App\Domain\Content\Models\Redirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * BR-008 ditegakkan di model (sumber kebenaran) agar berlaku di setiap
 * jalur tulis — form `RedirectResource`, impor WordPress (T-026), dan
 * pencatatan otomatis slug berita (T-018) — bukan hanya validasi form.
 */
it('menormalkan from_path apa pun jalur penulisannya', function (): void {
    $redirect = Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => 'SDIT-Tiara-Aksara/?utm=1#x',
        'to_url' => '/berita/baru',
        'status_code' => 301,
    ]);

    expect($redirect->from_path)->toBe('/sdit-tiara-aksara/');
});

it('menolak tujuan dengan host di luar allowlist', function (): void {
    expect(fn () => Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => '/lama',
        'to_url' => 'https://evil.example.com/phish',
        'status_code' => 301,
    ]))->toThrow(ValidationException::class);

    expect(Redirect::query()->count())->toBe(0);
});

it('menolak tujuan yang membentuk rantai', function (): void {
    Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => '/lama/',
        'to_url' => '/baru',
        'status_code' => 301,
    ]);

    expect(fn () => Redirect::query()->create([
        'from_host' => 'tiara.test',
        'from_path' => '/sangat-lama',
        'to_url' => '/lama',
        'status_code' => 301,
    ]))->toThrow(ValidationException::class);

    expect(Redirect::query()->count())->toBe(1);
});

it('menerima tujuan path internal dan https yang valid', function (): void {
    $domain = (string) config('tiara.domain');

    $redirect = Redirect::query()->create([
        'from_host' => $domain,
        'from_path' => '/lama',
        'to_url' => 'https://'.$domain.'/baru',
        'status_code' => 301,
    ]);

    expect($redirect->to_url)->toBe('https://'.$domain.'/baru');
});
