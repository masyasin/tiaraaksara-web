<?php

declare(strict_types=1);

use App\Domain\Content\Models\Redirect;
use App\Domain\Content\Services\RedirectDestinationValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * BR-008: tujuan hanya path internal (`/…`) atau `https://` dengan host
 * `*.TIARA_DOMAIN` atau `spmb.allowed_hosts`; rantai redirect ditolak.
 */
it('menerima path internal', function (): void {
    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate((string) config('tiara.domain'), '/berita/contoh'))->toBeNull();
});

it('menerima https dengan host apex atau subdomain TIARA_DOMAIN', function (): void {
    $validator = app(RedirectDestinationValidator::class);
    $domain = (string) config('tiara.domain');

    expect($validator->validate($domain, 'https://'.$domain.'/halaman'))->toBeNull()
        ->and($validator->validate($domain, 'https://sdit.'.$domain.'/halaman'))->toBeNull();
});

it('menerima https dengan host di spmb.allowed_hosts', function (): void {
    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate((string) config('tiara.domain'), 'https://spmb.tiaraaksara.sch.id/daftar'))->toBeNull();
});

it('menolak https dengan host di luar allowlist', function (): void {
    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate((string) config('tiara.domain'), 'https://evil.example.com/phish'))
        ->not->toBeNull();
});

it('menolak skema selain https dan path internal', function (): void {
    $validator = app(RedirectDestinationValidator::class);
    $domain = (string) config('tiara.domain');

    expect($validator->validate($domain, 'http://'.$domain.'/halaman'))->not->toBeNull()
        ->and($validator->validate($domain, 'javascript:alert(1)'))->not->toBeNull();
});

it('menolak URL protocol-relative yang menyamar sebagai path internal', function (): void {
    $validator = app(RedirectDestinationValidator::class);
    $domain = (string) config('tiara.domain');

    expect($validator->validate($domain, '//evil.example.com/phish'))->not->toBeNull();
});

it('menolak path dengan backslash atau karakter kendali', function (): void {
    $validator = app(RedirectDestinationValidator::class);
    $domain = (string) config('tiara.domain');

    expect($validator->validate($domain, '/\\evil.example.com'))->not->toBeNull()
        ->and($validator->validate($domain, "/baik\x00.com"))->not->toBeNull();
});

it('menolak https dengan komponen userinfo', function (): void {
    $validator = app(RedirectDestinationValidator::class);
    $domain = (string) config('tiara.domain');

    expect($validator->validate($domain, 'https://user@'.$domain.'/halaman'))->not->toBeNull();
});

it('menolak rantai: tujuan path internal menuju from_path redirect lain', function (): void {
    $domain = (string) config('tiara.domain');

    Redirect::query()->create([
        'from_host' => $domain,
        'from_path' => '/lama/',
        'to_url' => '/baru',
        'status_code' => 301,
    ]);

    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate($domain, '/lama'))->not->toBeNull();
});

it('menolak rantai: tujuan https menuju from_path redirect lain pada host yang sama', function (): void {
    $domain = (string) config('tiara.domain');

    Redirect::query()->create([
        'from_host' => $domain,
        'from_path' => '/lama/',
        'to_url' => '/baru',
        'status_code' => 301,
    ]);

    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate($domain, 'https://'.$domain.'/lama'))->not->toBeNull();
});

it('menerima tujuan path yang bukan from_path redirect manapun', function (): void {
    $domain = (string) config('tiara.domain');

    Redirect::query()->create([
        'from_host' => $domain,
        'from_path' => '/lama/',
        'to_url' => '/baru',
        'status_code' => 301,
    ]);

    $validator = app(RedirectDestinationValidator::class);

    expect($validator->validate($domain, '/lain-lagi'))->toBeNull();
});
