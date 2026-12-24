<?php

declare(strict_types=1);

use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Models\UnitProgram;
use App\Domain\Content\Services\PageDataService;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PrototypeContentSeeder;
use Database\Seeders\PrototypeData;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

/**
 * @return array<string, int>
 */
function seederCounts(): array
{
    return [
        'units' => Unit::query()->count(),
        'programs' => UnitProgram::query()->count(),
        'faqs' => Faq::query()->count(),
        'facilities' => Facility::query()->count(),
        'testimonials' => Testimonial::query()->count(),
        'posts' => Post::query()->count(),
        'blocks' => ContentBlock::query()->count(),
        'settings' => SiteSetting::query()->count(),
        'media' => Media::query()->count(),
    ];
}

it('mengisi konten prototipe, media, dan testimoni draft secara idempoten', function (): void {
    /** @var TestCase $this */
    $this->seed();

    expect(seederCounts())->toBe([
        'units' => 6,
        'programs' => 24,
        'faqs' => 32,
        'facilities' => 13,
        'testimonials' => 6,
        'posts' => 3,
        'blocks' => 29,
        'settings' => 23,
        'media' => 41,
    ]);

    $this->seed();

    expect(seederCounts())->toBe([
        'units' => 6,
        'programs' => 24,
        'faqs' => 32,
        'facilities' => 13,
        'testimonials' => 6,
        'posts' => 3,
        'blocks' => 29,
        'settings' => 23,
        'media' => 41,
    ]);

    expect(Testimonial::query()->where('status', 'published')->count())->toBe(0)
        ->and(Faq::query()->where('status', 'published')->count())->toBe(32)
        ->and(Post::query()->where('status', 'published')->count())->toBe(3)
        ->and(Facility::query()->where('status', 'published')->count())->toBe(13);

    $byCollection = Media::query()
        ->select('collection_name', DB::raw('COUNT(*) as total'))
        ->groupBy('collection_name')
        ->pluck('total', 'collection_name')
        ->all();

    expect($byCollection['model'] ?? 0)->toBe(5)
        ->and($byCollection['hero2'] ?? 0)->toBe(6)
        ->and($byCollection['hero3'] ?? 0)->toBe(6)
        ->and($byCollection['photo'] ?? 0)->toBe(10)
        ->and($byCollection['image'] ?? 0)->toBe(11)
        ->and($byCollection['cover'] ?? 0)->toBe(3);

    $unit = Unit::query()->where('slug', 'sdit')->firstOrFail();

    expect($unit->getFirstMedia('model'))->not->toBeNull()
        ->and($unit->getFirstMedia('model')?->getCustomProperty('alt'))->not->toBeNull()
        ->and($unit->getFirstMedia('model')?->hasGeneratedConversion('w480'))->toBeTrue();
});

it('menyediakan data JSON prototipe dan berkas foto yang lengkap', function (): void {
    $data = PrototypeData::all();

    expect($data['units'])->toHaveCount(6)
        ->and($data['photos'])->toHaveCount(39);

    foreach ($data['photos'] as $photo) {
        expect(PrototypeData::photoPath($photo['key']))->not->toBeNull();
    }
});

it('menolak DemoSeeder di produksi', function (): void {
    /** @var TestCase $this */
    app()->detectEnvironment(static fn (): string => 'production');

    expect(fn () => (new DemoSeeder)->run())
        ->toThrow(RuntimeException::class, 'local/staging');

    expect(User::query()->count())->toBe(0);
});

it('mengisi akun demo, revisi contoh, dan klik 30 hari di local', function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(UnitSeeder::class);
    $this->seed(PrototypeContentSeeder::class);
    app()->detectEnvironment(static fn (): string => 'local');

    (new DemoSeeder)->run();
    (new DemoSeeder)->run();

    expect(User::query()->whereIn('email', [
        'super@tiara.test',
        'yayasan@tiara.test',
        'admin.sdit@tiara.test',
        'admin.tkit@tiara.test',
        'editor.sdit@tiara.test',
    ])->count())->toBe(5)
        ->and(User::query()->where('email', 'super@tiara.test')->firstOrFail()->hasRole('super_admin'))->toBeTrue()
        ->and(ContentRevision::query()->where('status', 'submitted')->count())->toBe(1)
        ->and(DB::table('spmb_clicks')->count())->toBe(30 * 6 * 3);
});

it('mengisi berita demo bila belum ada berita sama sekali', function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(UnitSeeder::class);
    app()->detectEnvironment(static fn (): string => 'local');

    (new DemoSeeder)->run();

    expect(Post::query()->where('status', 'published')->count())->toBe(3);
});

it('tidak menduplikasi berita demo bila PrototypeContentSeeder sudah mengisi berita', function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(UnitSeeder::class);
    $this->seed(PrototypeContentSeeder::class);
    app()->detectEnvironment(static fn (): string => 'local');

    $before = Post::query()->count();

    (new DemoSeeder)->run();

    expect(Post::query()->count())->toBe($before);
});

it('menyamakan data seed dengan yang tampil di situs', function (): void {
    /** @var TestCase $this */
    $this->seed();

    $site = app(PageDataService::class)->build()['site'];

    expect($site['heroSlides'])->toHaveCount(3)
        ->and($site['heroSlides'][0]['title'])->toBe('Mahkota ilmu untuk generasi berakhlak mulia.')
        ->and($site['heroSlides'][0]['body'])->toBe('Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.')
        ->and($site['heroSlides'][0]['image']['alt'] ?? null)->toBe('Siswi Tiara Aksara dalam upacara bendera')
        ->and($site['spmbSteps'])->toBe(['Isi formulir pendaftaran', 'Tim SPMB menghubungi Anda', 'Kunjungi sekolah', 'Selesaikan administrasi'])
        ->and($site['ambulance']['enabled'])->toBeTrue()
        ->and(array_column($site['facilities'], 'name'))->toEqualCanonicalizing([
            'Kolam renang', 'Perpustakaan', 'Laboratorium', 'Taman bermain', 'Mushola',
            'Lapangan', 'Bank Mini & Tiara Mart', 'Unit kesehatan sekolah', 'Gazebo',
        ])
        ->and(array_filter(array_column($site['facilities'], 'image')))->toHaveCount(9);
});

it('tidak menggandakan slide pertama pada database yang di-seed versi lama', function (): void {
    /** @var TestCase $this */
    ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'hero',
        'title' => 'Selamat datang di Tiara Aksara',
        'body' => 'Enam jenjang pendidikan Islam dalam satu keluarga besar di Periuk, Kota Tangerang.',
        'status' => 'published',
        'sort_order' => 0,
    ]);

    $this->seed();

    expect(ContentBlock::query()->where('block_type', 'hero')->orderBy('sort_order')->pluck('title')->all())->toBe([
        'Mahkota ilmu untuk generasi berakhlak mulia.',
        'Belajar dengan adab dan prestasi',
        'Satu keluarga, enam jenjang',
    ]);
});

it('tidak menimpa slide pertama yang sudah disunting admin', function (): void {
    /** @var TestCase $this */
    ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'hero',
        'title' => 'Selamat datang di Tiara Aksara',
        'body' => 'Kalimat buatan admin.',
        'status' => 'published',
        'sort_order' => 0,
    ]);

    $this->seed();

    expect(ContentBlock::query()->where('title', 'Selamat datang di Tiara Aksara')->value('body'))->toBe('Kalimat buatan admin.');
});
