<?php

declare(strict_types=1);

use App\Domain\Content\Enums\PartnerGroup;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\SectionKey;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageCache;
use App\Domain\Content\Services\PageDataService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PortalContentSeeder;
use Database\Seeders\PrototypeContentSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

function portalDasar(): void
{
    seed(UnitSeeder::class);
    seed(SettingsSeeder::class);
}

/**
 * Seperti `php artisan db:seed --class=PortalContentSeeder`: event model aktif.
 */
function portalSeed(): void
{
    $command = artisan('db:seed', ['--class' => PortalContentSeeder::class, '--force' => true]);

    expect($command)->toBeInstanceOf(PendingCommand::class);
    $command->assertSuccessful();
}

/**
 * @return array<string, int>
 */
function portalHitungan(): array
{
    return [
        'blok' => ContentBlock::query()->count(),
        'staf' => Staff::query()->count(),
        'halaman' => Page::query()->count(),
        'unduhan' => Download::query()->count(),
        'media' => DB::table('media')->count(),
        'staf_unit' => DB::table('staff_units')->count(),
    ];
}

function portalSeksi(string $key, ?int $unit = null): ContentBlock
{
    return ContentBlock::query()
        ->where('block_type', 'section')
        ->where('label_small', $key)
        ->where('unit_id', $unit)
        ->orderBy('sort_order')
        ->orderBy('id')
        ->firstOrFail();
}

it('mengisi seluruh teks dan gambar yang sekarang tampil, terbit, saat dijalankan sendiri', function (): void {
    portalDasar();
    $versi = app(PageCache::class)->version();

    portalSeed();

    $site = app(PageDataService::class)->build()['site'];

    foreach (SectionKey::cases() as $key) {
        // `keseharian` hanya seksi halaman jenjang, tidak ada di beranda.
        if ($key->value === 'keseharian') {
            continue;
        }

        expect($site['sections'])->toHaveKey($key->value)
            ->and($site['sections'][$key->value]['hidden'])->toBeFalse();
    }

    expect($site['sections']['identitas']['image'])->not->toBeNull()
        ->and($site['sections']['sambutan']['image']['alt'])->toBe('Halaman dan gedung sekolah Tiara Aksara')
        ->and(array_column($site['sambutanPhotos'], 'alt'))->toBe(['Lapangan dan kompleks sekolah dari atas'])
        ->and($site['sections']['sambutan-ketua']['title'])->toBe('Selayang Pandang')
        ->and($site['sections']['sambutan-ketua']['lead'])->toStartWith('Dengan izin Allah SWT, Yayasan Tiara Aksara')
        ->and($site['sections']['ambulans']['image'])->not->toBeNull()
        ->and($site['sections']['sambutan']['lead'])->toContain('25 April 1997')
        ->and($site['ribbon'])->toBe(["Tahfidz Al-Qur'an", 'Multiple Intelligence', 'Terakreditasi A', 'Pembiasaan Ibadah', 'Kelas Industri', 'Ramah Anak', 'Kolam Renang', 'Sejak 1997'])
        ->and(array_column($site['curriculum'], 't'))->toBe(['Kurikulum Nasional', 'Kurikulum Khas Islami', 'Program Akademik', 'Program Khusus'])
        ->and($site['videos'])->toHaveCount(9)
        ->and(array_filter(array_column($site['videos'], 'image')))->toHaveCount(9)
        ->and($site['partners'][PartnerGroup::Ptn->value])->toHaveCount(6)
        ->and($site['partners'][PartnerGroup::Industri->value])->toHaveCount(8)
        ->and($site['partners'][PartnerGroup::Strategis->value])->toHaveCount(4)
        ->and(array_unique(array_column(array_column($site['partners']['industri'], 'image'), 'alt')))->toBe(['Logo mitra industri'])
        ->and(array_column($site['leaders'], 'name'))->toBe(['Lisnawati, S.Pd.I', 'Fitria Rachmawati, S.P., S.Pd', 'Sukma Sanjaya, S.Kom', 'H. Sayuti, S.Pd., M.Si'])
        ->and($site['leaders'][0]['units'])->toBe(['tkq', 'tkit'])
        ->and(array_filter(array_column($site['leaders'], 'image')))->toHaveCount(4)
        ->and($site['chairman']['name'])->toBe('H. Saiful Milah, S.Pd.I')
        ->and($site['chairman']['position'])->toBe('Ketua Yayasan')
        ->and($site['chairman']['image'])->not->toBeNull()
        ->and($site['downloads'])->toBe([['title' => 'Brosur dan biaya', 'period' => '', 'url' => 'https://tiaraaksara.sch.id/ppdb/', 'unit' => null]])
        ->and(app(PageCache::class)->version())->toBeGreaterThan($versi);

    $ambulans = Page::query()->where('slug', 'ambulans')->firstOrFail();

    expect($ambulans->getAttribute('status'))->toBe(PublishStatus::Published)
        ->and($ambulans->is_system)->toBeTrue()
        ->and($ambulans->body_html)->toContain('Biaya steam mobil Rp 60.000 ditanggung pengguna.')
        ->and($ambulans->getFirstMedia(MediaCollection::PAGE_COVER))->not->toBeNull()
        // Poster tampil selebar kolom baca (832 px); thumbnail 300 px jadi buram.
        ->and(getimagesize($ambulans->getFirstMedia(MediaCollection::PAGE_COVER)->getPath())[0])->toBeGreaterThanOrEqual(832)
        // Halaman profil dan kurikulum milik seeder konten lama.
        ->and(Page::query()->whereIn('slug', ['profil', 'kurikulum'])->count())->toBe(0);

    $sdit = app(PageDataService::class)->build('sdit');
    $unit = collect($sdit['units'])->firstWhere('id', 'sdit');
    $smkit = collect($sdit['units'])->firstWhere('id', 'smkit');

    expect($unit['sections'])->toHaveKeys(['alasan', 'kurikulum', 'keseharian', 'faq', 'spmb', 'berita'])
        ->and($unit['sections']['alasan']['title'])->toBe('Yang Kami Jaga di SDIT')
        ->and($unit['sections']['kurikulum']['title'])->toBe('Belajar di SDIT')
        ->and($unit['sections']['faq']['lead'])->toContain('{jam}')
        ->and($unit['sections']['spmb']['title'])->toBe('Kursi SDIT Tiara Aksara terbatas.')
        ->and($smkit['sections']['kurikulum']['title'])->toBe('Empat Kompetensi Keahlian');
});

it('tidak menggandakan apa pun saat diulang, juga lewat DatabaseSeeder', function (): void {
    seed(DatabaseSeeder::class);
    $awal = portalHitungan();

    seed(DatabaseSeeder::class);
    portalSeed();

    expect(portalHitungan())->toBe($awal)
        ->and(app(PageDataService::class)->build()['site']['ribbon'])->toHaveCount(8)
        ->and(app(PageDataService::class)->build()['site']['heroSlides'])->toHaveCount(3);

    $tautan = array_column(app(PageDataService::class)->build()['site']['heroSlides'], 'link');

    expect($tautan)->toBe([
        ['url' => '/#jenjang', 'label' => 'Lihat enam jenjang'],
        ['url' => '/#kehidupan', 'label' => 'Lihat kegiatan siswa'],
        ['url' => '/#tentang', 'label' => 'Tentang yayasan'],
    ]);
});

it('tidak pernah menimpa isi yang sudah diubah admin', function (): void {
    portalDasar();
    seed(PrototypeContentSeeder::class);
    portalSeed();

    portalSeksi('jenjang')->update(['title' => 'Judul dari admin', 'body' => 'Paragraf admin.']);
    portalSeksi('video')->update(['status' => 'draft']);
    Staff::query()->where('name', 'like', 'Sukma%')->firstOrFail()->update(['position' => 'Jabatan admin', 'status' => 'draft']);
    Page::query()->where('slug', 'ambulans')->firstOrFail()->update(['body_html' => '<p>Syarat dari admin.</p>']);
    ContentBlock::query()->where('block_type', 'video')->orderBy('sort_order')->firstOrFail()->delete();
    ContentBlock::query()->where('block_type', 'hero')->orderBy('sort_order')->firstOrFail()
        ->forceFill(['link_url' => null, 'link_label' => null, 'lock_version' => 2])->save();
    $hitungan = portalHitungan();

    portalSeed();

    expect(portalHitungan())->toBe($hitungan)
        ->and(portalSeksi('jenjang')->title)->toBe('Judul dari admin')
        ->and(portalSeksi('jenjang')->body)->toBe('Paragraf admin.')
        ->and(portalSeksi('video')->status)->toBe(PublishStatus::Draft)
        ->and(Staff::query()->where('name', 'like', 'Sukma%')->firstOrFail()->position)->toBe('Jabatan admin')
        ->and(Page::query()->where('slug', 'ambulans')->firstOrFail()->body_html)->toBe('<p>Syarat dari admin.</p>')
        ->and(ContentBlock::query()->where('block_type', 'video')->count())->toBe(8)
        ->and(ContentBlock::query()->where('block_type', 'hero')->orderBy('sort_order')->firstOrFail()->link_url)->toBeNull();
});

it('menyembunyikan blok pita prototipe yang belum disentuh, dan membiarkan yang sudah disunting', function (): void {
    portalDasar();
    seed(PrototypeContentSeeder::class);

    $disunting = ContentBlock::query()->where('block_type', 'ribbon')->where('title', 'Pendaftaran SPMB')->firstOrFail();
    $disunting->forceFill(['lock_version' => 2])->save();

    portalSeed();

    expect(ContentBlock::query()->where('block_type', 'ribbon')->where('title', 'Identitas Tiara Aksara')->firstOrFail()->status)->toBe(PublishStatus::Draft)
        ->and($disunting->refresh()->status)->toBe(PublishStatus::Published)
        ->and(app(PageDataService::class)->build()['site']['ribbon'])->toHaveCount(9);
});

it('tidak membuat unduhan brosur bila sudah ada unduhan terbit lain', function (): void {
    portalDasar();
    Download::factory()->published()->create(['title' => 'Brosur 2027', 'url' => 'https://drive.google.com/brosur']);

    portalSeed();

    expect(Download::query()->pluck('title')->all())->toBe(['Brosur 2027']);
});
