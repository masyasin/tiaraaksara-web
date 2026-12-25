<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

function privasiHtml(string $markdown): string
{
    SiteSetting::set(SiteSetting::PRIVACY_BODY, $markdown);

    return (string) get('http://'.config('tiara.domain').'/privasi')->assertOk()->getContent();
}

it('merender Markdown, sehingga tautan kebijakan SPMB bisa diklik', function (): void {
    $html = privasiHtml("## Aplikasi SPMB\n\nLihat [kebijakan SPMB](https://spmb.tiaraaksara.sch.id/privasi).\n\n- log server\n- cookie tema");

    expect($html)->toContain('<h2>Aplikasi SPMB</h2>')
        ->and($html)->toContain('<a href="https://spmb.tiaraaksara.sch.id/privasi">kebijakan SPMB</a>')
        ->and($html)->toContain('<li>log server</li>');
});

it('membuang HTML mentah dan menolak tautan tidak aman', function (): void {
    $html = privasiHtml("Halo <script>alert(1)</script> <img src=x onerror=alert(2)>\n\n<iframe src=\"https://jahat.test\"></iframe>\n\n[klik](javascript:alert(3)) [data](data:text/html,x)");

    expect($html)->not->toContain('<script>alert')
        ->and($html)->not->toContain('onerror')
        ->and($html)->not->toContain('<iframe')
        ->and($html)->not->toContain('javascript:')
        ->and($html)->not->toContain('data:text')
        ->and($html)->toContain('Halo');
});
