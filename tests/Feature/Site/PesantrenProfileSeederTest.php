<?php

declare(strict_types=1);

use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use App\Models\Unit;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PesantrenProfileSeeder;
use Database\Seeders\PrototypeContentSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

function jenjangPesantren(): Unit
{
    return Unit::query()->where('slug', 'pesantren')->firstOrFail();
}

/**
 * @return array<string, int>
 */
function hitunganPesantren(): array
{
    return [
        'blok' => ContentBlock::query()->count(),
        'faq' => Faq::query()->count(),
        'staf' => Staff::query()->count(),
        'album' => Album::query()->count(),
        'media' => DB::table('media')->count(),
    ];
}

it('mengisi halaman Pesantren dari profilnya, tanpa sisa identitas Tiara Aksara', function (): void {
    seed(DatabaseSeeder::class);

    $data = collect(app(PageDataService::class)->build('pesantren')['units'])->firstWhere('id', 'pesantren');
    $extra = app(SubPageDataService::class)->unit(jenjangPesantren());
    $semua = (string) json_encode([$data, $extra], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    expect($data['name'])->toBe("Pondok Pesantren Daar el-'Allaamah")
        ->and($data['theme']['brand'])->toBe('0 112 110')
        ->and($data['sections']['identitas']['title'])->toBe("Daar el-'Allaamah")
        ->and($data['sections']['identitas']['lead'])->toBe('Pondok Pesantren')
        ->and($data['sections']['identitas']['link'])->toBe('https://www.instagram.com/daarelallaamah')
        ->and($data['sections']['identitas']['image']['alt'])->toBe("Logo Pondok Pesantren Daar el-'Allaamah")
        ->and($data['sections']['footer']['title'])->toBe('Yayasan Daar El-Allaamah')
        ->and($data['sections']['footer']['lead'])->toContain('Leuwisadeng')
        ->and($data['facilities'])->toBe([])
        ->and($data['images']['hero2']['alt'])->toStartWith('Rancangan masjid')
        ->and($data['images']['hero3']['alt'])->toStartWith('Rancangan gedung pendidikan')
        ->and($data['faq'])->toHaveCount(9)
        ->and($extra['vision'])->toStartWith('Menjadi Pondok Pesantren terbaik')
        ->and($extra['missions'])->toHaveCount(7)
        ->and($extra['greeting'])->toContain('amanah dari Allah')
        ->and($extra['head']['name'])->toBe('K.H. Saiful Milah, S.Pd.I')
        ->and($extra['staff'])->toHaveCount(5)
        // Profil memuat foto semua pengurus.
        ->and(array_filter(array_column($extra['staff'], 'image')))->toHaveCount(5)
        ->and($extra['head']['image'])->not->toBeNull()
        ->and($extra['gallery'])->toHaveCount(5)
        ->and($semua)->not->toContain('Tiara Aksara')
        ->and($semua)->not->toContain('SMKIT')
        // Nomor rekening di profil tidak dipublikasikan.
        ->and($semua)->not->toContain('7304');

    expect(array_column(app(PageDataService::class)->build()['site']['gallery'], 'album'))
        ->not->toContain('rancangan-kawasan-pesantren');
});

it('tidak menimpa isi yang sudah disunting dan tidak menggandakan saat diulang', function (): void {
    seed(UnitSeeder::class);
    seed(SettingsSeeder::class);
    seed(PrototypeContentSeeder::class);
    jenjangPesantren()->update(['name' => 'Pesantren Daar']);

    seed(PesantrenProfileSeeder::class);
    $sesudahSekali = hitunganPesantren();
    jenjangPesantren()->update(['intro' => 'Pengantar buatan admin.']);
    seed(PesantrenProfileSeeder::class);

    expect(jenjangPesantren()->name)->toBe('Pesantren Daar')
        ->and(jenjangPesantren()->full_name)->toBe("Pondok Pesantren Daar el-'Allaamah")
        ->and(jenjangPesantren()->intro)->toBe('Pengantar buatan admin.')
        ->and(hitunganPesantren())->toBe($sesudahSekali);
});
