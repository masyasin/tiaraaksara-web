<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Redirect;
use App\Domain\Content\Services\WordpressClient;
use App\Domain\Content\Services\WordpressImporter;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

require_once __DIR__.'/WordpressFixtures.php';

uses(RefreshDatabase::class);

// Disk tersendiri: uji lain yang berjalan bersamaan berbagi disk `public` tiruan.
const WP_DISK = 'wp-impor-uji';

beforeEach(function (): void {
    // Media library menolak disk yang tidak terdaftar di konfigurasi.
    config([
        'filesystems.disks.'.WP_DISK => ['driver' => 'local', 'url' => '/storage', 'visibility' => 'public'],
        'media-library.disk_name' => WP_DISK,
    ]);
    Storage::fake(WP_DISK, ['url' => '/storage']);
    Sleep::fake();

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(UnitSeeder::class);
    // Halaman situs ikut dibuka di berkas ini; job PHP di CI tidak membangun aset.
    $this->disableVite();
});

afterEach(function (): void {
    @unlink(wpCsv());
    Storage::disk(WP_DISK)->deleteDirectory('');
});

/** Berkas laporan CSV; dipisah per proses agar uji paralel tidak bertabrakan. */
function wpCsv(): string
{
    return sys_get_temp_dir().DIRECTORY_SEPARATOR.'wp-laporan-uji-'.getmypid().'.csv';
}

/** Alamat di situs baru; rute publik terikat pada `tiara.domain`. */
function wpPortal(string $path): string
{
    return 'http://'.config('tiara.domain').$path;
}

function wpAdmin(): User
{
    $admin = User::factory()->create(['all_units' => true, 'status' => 'active']);
    $admin->assignRole(Role::SuperAdmin->value);

    return $admin;
}

function wpFacility(PublishStatus $status = PublishStatus::Published): Facility
{
    return Facility::query()->create([
        'name' => 'Ruang kelas',
        'slug' => 'ruang-kelas',
        'description' => 'Ruang belajar.',
        'status' => $status,
    ]);
}

/**
 * @param  array<string, mixed>  $options
 */
function wpImport(array $options = []): int
{
    return Artisan::call('tiara:import-wordpress', ['--laporan' => wpCsv()] + $options);
}

/** Semua teks yang tersimpan di tabel konten, untuk memeriksa data pribadi. */
function wpStoredText(): string
{
    $tables = ['posts', 'albums', 'facilities', 'pages', 'media', 'content_revisions', 'redirects', 'audit_logs', 'notifications'];

    return wpWithoutGeneratedIds(implode("\n", array_map(
        static fn (string $table): string => (string) json_encode(DB::table($table)->get(), JSON_UNESCAPED_UNICODE),
        $tables,
    )));
}

/**
 * Ganti pengenal acak buatan sistem (hex 32/64, UUID, ULID, nama berkas sementara)
 * dengan `#`. Isinya acak sehingga sesekali memuat "1990" dan terbaca sebagai data
 * lahir. Data dari situs sumber tidak berbentuk begini, jadi tetap terpindai.
 */
function wpWithoutGeneratedIds(string $text): string
{
    return (string) preg_replace(
        '/\b(?:[0-9a-f]{64}|[0-9a-f]{32}|[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}'
        .'|01[0-9A-HJKMNP-TV-Z]{24}|tia[0-9A-F]{1,4}|tiara-photo-[A-Za-z0-9]{6})\b/',
        '#',
        $text,
    );
}

it('melaporkan jumlah dan perkiraan unduhan saat dry-run tanpa menulis apa pun', function (): void {
    wpSampleSite()->install();
    wpFacility();

    $report = app(WordpressImporter::class)->run(dryRun: true, submitter: null);

    expect($report->count('berita_baru'))->toBe(2)
        ->and($report->count('gambar_berita'))->toBe(3)
        ->and($report->count('album_baru'))->toBe(1)
        ->and($report->count('foto_album'))->toBe(2)
        ->and($report->count('foto_fasilitas'))->toBe(1)
        ->and($report->count('redirect_baru'))->toBeGreaterThan(2)
        ->and($report->bytes)->toBe(6000)
        ->and(Post::query()->count())->toBe(0)
        ->and(Album::query()->count())->toBe(0)
        ->and(Media::query()->count())->toBe(0)
        ->and(Redirect::query()->count())->toBe(0)
        ->and(ContentRevision::query()->count())->toBe(0)
        ->and(Storage::disk(WP_DISK)->allFiles())->toBe([]);

    Http::assertNotSent(static fn ($request): bool => str_contains($request->url(), '/wp-content/uploads/'));
});

it('menerbitkan berita dengan tanggal asli, unit dari kategori, dan isi bersih', function (): void {
    wpSampleSite()->install();

    expect(wpImport())->toBe(0);

    $post = Post::query()->where('legacy_wp_id', 101)->sole();

    expect($post->status)->toBe(PostStatus::Published)
        ->and($post->published_at->toDateTimeString())->toBe('2024-03-05 02:00:00')
        ->and($post->title)->toBe('Lomba – SDIT')
        ->and($post->excerpt)->toBe('Ringkasan 101')
        ->and($post->slug)->toMatch('/^[a-z0-9]+(-[a-z0-9]+)*$/')
        ->and($post->legacy_path)->toBe('/lomba-%f0%9f%8e%89-sdit/')
        ->and($post->units()->pluck('slug')->all())->toBe(['sdit'])
        ->and($post->body_html)->toContain('Siswa <strong>SDIT</strong> juara.')
        ->and($post->body_html)->toContain('href="/daftar"')
        ->and(substr_count($post->body_html, '<img'))->toBe(2)
        ->and($post->body_html)->toContain('src="/storage/')
        ->and($post->body_html)->not->toContain('wp-content')
        ->and($post->body_html)->not->toContain('jahat.example')
        ->and($post->body_html)->not->toContain('ziadsistem')
        ->and($post->body_html)->not->toContain('5 Maret 2024')
        ->and($post->body_html)->not->toContain('alert')
        ->and($post->getMedia('cover'))->toHaveCount(1)
        ->and($post->getMedia('inline'))->toHaveCount(2)
        ->and($post->getFirstMedia('cover')->getCustomProperty('alt'))->toBe('Lomba – SDIT, foto 1');

    $yayasan = Post::query()->where('legacy_wp_id', 102)->sole();

    expect($yayasan->units()->count())->toBe(0)
        ->and($yayasan->body_html)->toContain('Kegiatan berjalan lancar.')
        ->and($yayasan->getMedia('inline'))->toHaveCount(0);

    /** @var TestCase $this */
    $this->get(wpPortal('/berita/'.$post->slug))->assertOk();
});

it('memetakan kategori TPQ ke unit TKQ', function (): void {
    $site = new WpFakeSite;
    $site->addPost(7, 'ngaji-sore', 'Ngaji sore', '<p>Santri mengaji.</p>', [19]);
    $site->install();

    wpImport();

    expect(Post::query()->sole()->units()->pluck('slug')->all())->toBe(['tkq']);
});

it('menyaring pengenal acak tanpa menyembunyikan data pribadi', function (): void {
    $generated = implode(' ', [
        '/storage/3/1990945f7e88fd21343e630952336cd1.jpg',
        str_pad('1991', 64, 'a'),
        '5f0c1991-3a2b-4c1d-9e8f-001199100000',
        '01JG1991ABCDEFGHJKMNPQRSTV',
        'tia1991',
        'tiara-photo-a1990b',
    ]);
    $private = 'NUPTK 1234567890123456; Tangerang, 1 Januari 1990; /storage/2/ijazah-fulan-1991.jpg';

    expect(wpWithoutGeneratedIds($generated))->not->toContain('199')
        ->and(wpWithoutGeneratedIds($private))->toBe($private);
});

it('tidak pernah menyimpan NUPTK atau tempat dan tanggal lahir', function (): void {
    wpSampleSite()->install();
    wpFacility();
    wpAdmin();

    wpImport();

    $stored = wpStoredText();
    $secrets = [
        '1234567890123456', '9876543210987654', '1111222233334444',
        '1990', '1991', 'Rahasiakota', 'Rahasiadesa', 'NUPTK',
    ];

    // Satu per satu: `not->toContain(a, b)` lolos asalkan salah satu saja tidak ada.
    foreach ($secrets as $secret) {
        expect($stored)->not->toContain($secret);
    }

    Http::assertNotSent(static fn ($request): bool => str_contains($request->url(), '/wp/v2/pages/17'));
});

it('bisa diulang tanpa duplikasi dan tanpa menimpa suntingan admin', function (): void {
    wpSampleSite()->install();
    wpFacility();
    wpAdmin();

    wpImport();

    $count = static fn (): array => [
        Post::query()->count(),
        Album::query()->count(),
        Media::query()->count(),
        Redirect::query()->count(),
        ContentRevision::query()->count(),
    ];
    $before = $count();

    Post::query()->where('legacy_wp_id', 101)->sole()->update(['title' => 'Judul suntingan admin']);
    Album::query()->sole()->update(['title' => 'Album suntingan admin']);
    Redirect::query()->where('from_path', '/kabar-yayasan/')->sole()->update(['to_url' => '/profil']);
    Post::query()->where('legacy_wp_id', 102)->sole()->delete();

    expect(wpImport())->toBe(0)
        ->and($count())->toBe([$before[0] - 1, $before[1], $before[2], $before[3], $before[4]])
        ->and(Post::query()->withTrashed()->count())->toBe($before[0])
        ->and(Post::query()->where('legacy_wp_id', 101)->sole()->title)->toBe('Judul suntingan admin')
        ->and(Album::query()->sole()->title)->toBe('Album suntingan admin')
        ->and(Redirect::query()->where('from_path', '/kabar-yayasan/')->sole()->to_url)->toBe('/profil');
});

it('tidak menghidupkan kembali album dan redirect yang dihapus admin', function (): void {
    wpSampleSite()->install();

    wpImport();

    Album::query()->sole()->delete();
    Redirect::query()->where('from_path', '/sdit-tiara-aksara/')->sole()->delete();

    expect(wpImport())->toBe(0)
        ->and(Album::query()->count())->toBe(0)
        ->and(Redirect::query()->where('from_path', '/sdit-tiara-aksara/')->exists())->toBeFalse();
});

it('menyimpan semua berkas lewat media library', function (): void {
    wpSampleSite()->install();
    wpFacility();
    wpAdmin();

    wpImport();

    $disk = Storage::disk(WP_DISK);

    expect(Media::query()->count())->toBeGreaterThan(0)
        ->and($disk->files())->toBe([])
        ->and($disk->directories())->toHaveCount(Media::query()->count());

    foreach ($disk->directories() as $directory) {
        expect(Media::query()->whereKey((int) $directory)->exists())->toBeTrue();
    }
});

it('membuat album draf dengan alt otomatis tanpa foto ganda', function (): void {
    wpSampleSite()->install();

    wpImport();

    $album = Album::query()->sole();

    expect($album->slug)->toBe('munaqosyah')
        ->and($album->getAttribute('status'))->toBe(PublishStatus::Draft)
        ->and($album->getAttribute('category')->value)->toBe('munaqosyah')
        ->and($album->getMedia('gallery'))->toHaveCount(2)
        ->and($album->getMedia('gallery')->map(fn (Media $media) => $media->getCustomProperty('alt'))->all())
        ->toBe(['Munaqosyah, foto 1', 'Munaqosyah, foto 2']);
});

it('mengajukan foto fasilitas terbit sebagai revisi, bukan langsung tayang', function (): void {
    wpSampleSite()->install();
    $facility = wpFacility();
    $admin = wpAdmin();
    $reviewer = wpAdmin();

    wpImport(['--pengaju' => $admin->email]);

    expect($facility->refresh()->getMedia('gallery'))->toHaveCount(0)
        ->and($facility->getMedia('pending'))->toHaveCount(1)
        ->and($facility->getFirstMedia('pending')->getCustomProperty('alt'))->toBe('Ruang kelas, foto 1');

    $revision = ContentRevision::query()->forEntity('facility', $facility->id)->submitted()->sole();

    expect((int) $revision->submitted_by)->toBe($admin->id);

    app(ApproveRevision::class)->handle($revision, $reviewer);

    expect($facility->refresh()->getMedia('gallery'))->toHaveCount(1)
        ->and($facility->getMedia('pending'))->toHaveCount(0)
        ->and($facility->name)->toBe('Ruang kelas');

    wpImport(['--pengaju' => $admin->email]);

    expect($facility->refresh()->getMedia('gallery'))->toHaveCount(1)
        ->and(ContentRevision::query()->forEntity('facility', $facility->id)->count())->toBe(1);
});

it('mengisi galeri fasilitas draf langsung', function (): void {
    wpSampleSite()->install();
    $facility = wpFacility(PublishStatus::Draft);

    wpImport();

    expect($facility->refresh()->getMedia('gallery'))->toHaveCount(1)
        ->and(ContentRevision::query()->count())->toBe(0);
});

it('melewati foto fasilitas terbit bila tidak ada pengaju', function (): void {
    wpSampleSite()->install();
    $facility = wpFacility();

    $report = app(WordpressImporter::class)->run(dryRun: false, submitter: null);

    expect($facility->refresh()->getMedia('pending'))->toHaveCount(0)
        ->and($report->count('fasilitas_dilewati'))->toBeGreaterThan(0)
        ->and(implode("\n", $report->notes))->toContain('pengaju');
});

it('mengalihkan alamat lama dengan 301 dan mencatat yang tanpa padanan', function (): void {
    wpSampleSite()->install();
    wpFacility();

    wpImport();

    $post = Post::query()->where('legacy_wp_id', 101)->sole();

    /** @var TestCase $this */
    $this->get(wpPortal('/lomba-%F0%9F%8E%89-sdit/'))
        ->assertStatus(301)
        ->assertHeader('Location', '/berita/'.$post->slug);
    $this->get(wpPortal('/sdit-tiara-aksara/'))
        ->assertStatus(301)
        ->assertHeader('Location', 'https://sdit.'.config('tiara.domain').'/');
    $this->get(wpPortal('/category/online-course/'))
        ->assertStatus(301)
        ->assertHeader('Location', '/berita/unit/sdit');
    $this->get(wpPortal('/ruang-kelas/'))
        ->assertStatus(301)
        ->assertHeader('Location', '/fasilitas/ruang-kelas');

    $csv = (string) file_get_contents(wpCsv());

    expect($csv)->toContain('https://tiaraaksara.sch.id/shop/')
        ->and($csv)->toContain('https://tiaraaksara.sch.id/percobaan-database-5/')
        ->and($csv)->not->toContain('sdit-tiara-aksara')
        ->and(Redirect::query()->where('from_path', '/')->exists())->toBeFalse();
});

it('menolak gambar di luar batas dan tipe yang bukan foto', function (): void {
    $site = new WpFakeSite;
    $site->addMedia(1, 'palsu.jpg', 1000, 'image/jpeg', '<?php echo 1;');
    $site->addMedia(2, 'gerak.gif', 1000, 'image/gif');
    $site->addMedia(3, 'raksasa.jpg', 20 * 1024 * 1024);
    $site->addPost(9, 'campur', 'Berkas campur', '<p>Isi.</p>'
        .'<img class="wp-image-1" src="'.$site->url('palsu.jpg').'">'
        .'<img class="wp-image-2" src="'.$site->url('gerak.gif').'">'
        .'<img class="wp-image-3" src="'.$site->url('raksasa.jpg').'">', [18]);
    $site->install();

    wpImport();

    expect(Post::query()->sole()->body_html)->not->toContain('<img')
        ->and(Media::query()->count())->toBe(0);

    Http::assertNotSent(static fn ($request): bool => str_contains($request->url(), 'raksasa')
        || str_contains($request->url(), 'gerak.gif'));
});

it('menunda berita bila unduhan gagal sementara lalu melanjutkannya saat diulang', function (): void {
    $site = wpSampleSite();
    $site->fail['/wp-content/uploads/a/dua.jpg'] = 503;
    $site->install();

    expect(wpImport())->toBe(1)
        ->and(Post::query()->pluck('legacy_wp_id')->all())->toBe([102]);

    $site->fail = [];

    expect(wpImport())->toBe(0)
        ->and(Post::query()->count())->toBe(2);
});

it('tidak mengikuti pengalihan ke host lain', function (): void {
    $site = wpSampleSite();
    $site->moved['/wp-content/uploads/a/dua.jpg'] = 'https://jahat.example.com/dua.jpg';
    $site->install();

    wpImport();

    expect(substr_count(Post::query()->where('legacy_wp_id', 101)->sole()->body_html, '<img'))->toBe(1);

    Http::assertNotSent(static fn ($request): bool => str_contains($request->url(), 'jahat.example'));
});

it('hanya mengizinkan host situs lama', function (string $url): void {
    expect(app(WordpressClient::class)->allowedUrl($url))->toBeNull();
})->with([
    'https://jahat.example.com/a.jpg',
    'https://tiaraaksara.sch.id.jahat.com/a.jpg',
    'https://jahat.com/?u=https://tiaraaksara.sch.id/',
    'https://tiaraaksara.sch.id@jahat.com/a.jpg',
    'https://tiaraaksara.sch.id:8080/a.jpg',
    'file:///etc/passwd',
    'http://127.0.0.1/a.jpg',
    'https://admin.tiaraaksara.sch.id/a.jpg',
]);

it('menaikkan http ke https untuk host situs lama', function (): void {
    expect(app(WordpressClient::class)->allowedUrl('http://www.tiaraaksara.sch.id/a.jpg'))
        ->toBe('https://tiaraaksara.sch.id/a.jpg');
});

it('menolak sumber di luar domain situs lama', function (): void {
    wpSampleSite()->install();

    expect(wpImport(['--sumber' => 'jahat.example.com']))->toBe(1)
        ->and(Post::query()->count())->toBe(0);

    Http::assertNothingSent();
});
