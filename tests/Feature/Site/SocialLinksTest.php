<?php

declare(strict_types=1);

use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\PageDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mengirim label media sosial persis seperti yang dikenali ikon, tanpa tautan kosong', function (): void {
    SiteSetting::set(SiteSetting::CONTACT_SOCIALS, [
        'instagram' => 'https://www.instagram.com/tiaraaksara',
        'youtube' => 'https://www.youtube.com/@tiaraaksara',
        'tiktok' => 'https://www.tiktok.com/@tiaraaksara',
        'facebook' => '',
    ]);

    $socials = app(PageDataService::class)->build()['site']['contact']['socials'];

    // Ejaan harus sama dengan kunci di `SocialIcon.tsx`; beda satu huruf besar = ikon kosong.
    expect(array_column($socials, 'label'))->toEqualCanonicalizing(['Instagram', 'YouTube', 'TikTok']);
});
