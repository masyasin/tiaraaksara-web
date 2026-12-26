<?php

declare(strict_types=1);

use App\Domain\Content\Services\PageDataService;
use App\Models\Unit;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

it('mengirim nomor panitia jenjang beserta label lokalnya', function (): void {
    Unit::factory()->create(['slug' => 'sdit', 'sort_order' => 0, 'whatsapp_e164' => '6281299990000']);
    Unit::factory()->create(['slug' => 'tkit', 'sort_order' => 1, 'whatsapp_e164' => null]);

    $units = app(PageDataService::class)->build()['units'];

    expect($units[0])->toMatchArray(['whatsapp' => '6281299990000', 'whatsappLabel' => '0812 9999 0000'])
        ->and($units[1])->toMatchArray(['whatsapp' => '', 'whatsappLabel' => '']);
});

// Salinan nomor yayasan di kolom unit membuat ganti nomor di Pengaturan Situs
// tidak berpengaruh di halaman jenjang (04: NULL = pakai kontak global).
it('seeder unit tidak mengisi nomor dan tidak menimpa isian admin', function (): void {
    seed(UnitSeeder::class);
    expect(Unit::query()->whereNotNull('whatsapp_e164')->count())->toBe(0);

    Unit::query()->where('slug', 'sdit')->sole()->forceFill(['whatsapp_e164' => '6281299990000'])->save();
    seed(UnitSeeder::class);

    expect(Unit::query()->where('slug', 'sdit')->sole()->getAttribute('whatsapp_e164'))->toBe('6281299990000');
});
