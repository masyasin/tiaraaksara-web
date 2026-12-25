<?php

declare(strict_types=1);

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\PageCache;
use App\Domain\Content\Services\PreviewTokenService;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->disableVite();
    Storage::fake('public');
});

function pratinjauFoto(ContentBlock $owner, string $collection, string $alt): Media
{
    $file = UploadedFile::fake()->image('foto.jpg', 200, 100);

    return $owner->storeValidatedPhoto($file, $collection, app(MediaValidator::class)->inspect($file, $collection), $alt);
}

/**
 * Revisi menunggu persetujuan: snapshot dari isian baru, tabel tidak berubah.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>|null  $media
 */
function pratinjauRevisi(ContentBlock|Faq|Page|Post|Unit $entity, array $attributes, RevisionAction $action = RevisionAction::Update, ?array $media = null): ContentRevision
{
    $snapshot = $entity->buildSubmissionSnapshot($attributes);

    if ($media !== null) {
        $snapshot['media'] = $media;
    }

    return ContentRevision::query()->create([
        'revisable_type' => $entity->revisionAlias(),
        'revisable_id' => $entity->getKey(),
        'unit_id' => null,
        'action' => $action,
        'status' => 'submitted',
        'snapshot' => $snapshot,
        'submitted_by' => User::factory()->create()->getKey(),
    ]);
}

/**
 * @return array<string, mixed>
 */
function pratinjauData(ContentRevision $revision): array
{
    $token = app(PreviewTokenService::class)->issue($revision);
    $response = get('http://'.config('tiara.domain').'/pratinjau/'.$token)->assertOk();

    preg_match('/<script type="application\/json" id="page-data"[^>]*>(.*?)<\/script>/s', (string) $response->getContent(), $m);

    expect($m)->toHaveCount(2);

    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
}

it('menampilkan isi revisi blok portal tanpa mengubah konten terbit maupun versi cache', function (): void {
    $block = ContentBlock::query()->create(['block_type' => 'reason', 'title' => 'Judul terbit', 'body' => 'Isi', 'status' => 'published', 'sort_order' => 0]);
    $version = app(PageCache::class)->version();
    $lock = $block->fresh()->lock_version;

    $data = pratinjauData(pratinjauRevisi($block, ['title' => 'Judul usulan']));

    expect($data['preview'])->toBeTrue()
        ->and(array_column($data['site']['reasons'], 't'))->toBe(['Judul usulan'])
        ->and($block->fresh()->title)->toBe('Judul terbit')
        ->and($block->fresh()->lock_version)->toBe($lock)
        ->and(app(PageCache::class)->version())->toBe($version);
});

it('menampilkan konten yang masih draf seperti setelah disetujui', function (): void {
    $faq = Faq::query()->create(['question' => 'Draf lama', 'answer' => 'Jawab', 'status' => 'draft', 'sort_order' => 0]);

    $data = pratinjauData(pratinjauRevisi($faq, ['question' => 'Pertanyaan usulan'], RevisionAction::Publish));

    expect(array_column($data['site']['faqs'], 'q'))->toBe(['Pertanyaan usulan'])
        ->and($faq->fresh()->status->value)->toBe('draft');
});

it('menyembunyikan konten pada pratinjau penarikan', function (): void {
    $faq = Faq::query()->create(['question' => 'Akan ditarik', 'answer' => 'Jawab', 'status' => 'published', 'sort_order' => 0]);

    $data = pratinjauData(pratinjauRevisi($faq, ['status' => 'draft'], RevisionAction::Unpublish));

    expect($data['site']['faqs'])->toBe([])
        ->and($faq->fresh()->status->value)->toBe('published');
});

it('membuka halaman berita untuk revisi berita, dengan HTML yang disanitasi', function (): void {
    $post = Post::factory()->create(['title' => 'Judul lama', 'status' => 'draft']);

    $data = pratinjauData(pratinjauRevisi($post, ['title' => 'Judul usulan', 'body_html' => '<p>Isi usulan</p><script>alert(1)</script>']));

    expect($data['newsPage']['view'])->toBe('show')
        ->and($data['newsPage']['post']['title'])->toBe('Judul usulan')
        ->and($data['newsPage']['post']['html'])->toContain('Isi usulan')
        ->and($data['newsPage']['post']['html'])->not->toContain('script')
        ->and($post->fresh()->title)->toBe('Judul lama');
});

it('membuka halaman teks untuk revisi halaman', function (): void {
    $page = Page::factory()->published()->system()->create(['slug' => 'kurikulum', 'title' => 'Kurikulum', 'body_html' => '<p>Lama</p>']);

    $data = pratinjauData(pratinjauRevisi($page, ['body_html' => '<p>Usulan</p>']));

    expect($data['page'])->toMatchArray(['view' => 'text', 'title' => 'Kurikulum', 'html' => '<p>Usulan</p>']);
});

it('membuka halaman jenjang untuk revisi unit', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit', 'vision' => 'Visi lama']);

    $data = pratinjauData(pratinjauRevisi($unit, ['vision' => 'Visi usulan']));

    expect($data['page'])->toMatchArray(['view' => 'unit', 'unit' => 'sdit', 'vision' => 'Visi usulan'])
        ->and($unit->fresh()->vision)->toBe('Visi lama');
});

it('memakai foto dari revisi dan tidak menghapus berkas foto terbit', function (): void {
    $block = ContentBlock::query()->create(['block_type' => 'hero', 'title' => 'Slide', 'body' => 'Isi', 'status' => 'published', 'sort_order' => 0]);
    $lama = pratinjauFoto($block, MediaCollection::BLOCK_IMAGE, 'Foto lama');
    // Foto usulan menunggu di koleksi `pending` sampai disetujui (ADR-005).
    $berkas = UploadedFile::fake()->image('baru.jpg', 200, 100);
    $baru = $block->addMedia($berkas)->withCustomProperties(['alt' => 'Foto baru', 'width' => 200, 'height' => 100])->toMediaCollection(MediaCollection::PENDING);

    $data = pratinjauData(pratinjauRevisi($block, [], media: [MediaCollection::BLOCK_IMAGE => [(int) $baru->getKey()]]));

    expect($data['site']['heroSlides'][0]['image']['alt'])->toBe('Foto baru')
        ->and(Media::query()->find($lama->getKey())?->collection_name)->toBe(MediaCollection::BLOCK_IMAGE)
        ->and(Media::query()->find($baru->getKey())?->collection_name)->toBe(MediaCollection::PENDING)
        ->and(is_file($lama->getPath()))->toBeTrue();
});

it('tetap menampilkan situs bila entitas revisi sudah tidak ada', function (): void {
    $faq = Faq::query()->create(['question' => 'Sementara', 'answer' => 'Jawab', 'status' => 'published', 'sort_order' => 0]);
    $revision = pratinjauRevisi($faq, []);
    $faq->delete();

    expect(pratinjauData($revision)['preview'])->toBeTrue();
});
