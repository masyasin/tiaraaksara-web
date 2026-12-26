<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Services\PageCache;
use App\Filament\Resources\Facilities\Pages\ListFacilities;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\PortalBlocks\Pages\CreatePortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\EditPortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\ListPortalBlocks;
use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function portalBlockUser(Role $role, bool $allUnits): User
{
    $user = User::factory()->create(['all_units' => $allUnits]);
    $user->assignRole($role->value);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function portalBlock(array $attributes = []): ContentBlock
{
    return ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Judul terbit',
        'body' => 'Isi terbit',
        'status' => 'published',
        'sort_order' => 10,
        ...$attributes,
    ]);
}

function portalBlockJpeg(string $name): UploadedFile
{
    return UploadedFile::fake()->image($name, 1200, 800);
}

function portalBlockWithPhoto(string $status = 'published'): ContentBlock
{
    $block = portalBlock(['block_type' => 'hero', 'status' => $status]);
    $file = portalBlockJpeg('lama.jpg');
    $info = app(MediaValidator::class)->inspect($file, MediaCollection::BLOCK_IMAGE);
    $block->storeValidatedPhoto($file, MediaCollection::BLOCK_IMAGE, $info, 'Foto lama');

    return $block;
}

/**
 * @return list<string>
 */
function portalBlockPhotos(ContentBlock $block): array
{
    return $block->fresh()
        ?->getMedia(MediaCollection::BLOCK_IMAGE)
        ->map(static fn ($media): string => (string) $media->getCustomProperty('alt'))
        ->values()
        ->all() ?? [];
}

/**
 * Dua baris terbit berurutan 10 dan 20 untuk satu tabel ber-urut-tarik.
 *
 * @return array{0: Model, 1: Model}
 */
function reorderRows(string $table, ?Unit $first = null, ?Unit $second = null): array
{
    $rows = [];

    foreach ([10 => $first, 20 => $second] as $order => $unit) {
        $row = match ($table) {
            'blok' => portalBlock(['title' => "Blok {$order}", 'sort_order' => $order]),
            'faq' => Faq::factory()->create([
                'unit_id' => $unit?->getKey(),
                'status' => PublishStatus::Published->value,
                'sort_order' => $order,
            ]),
            'fasilitas' => Facility::query()->create([
                'name' => "Fasilitas {$order}",
                'description' => 'Deskripsi.',
                'is_featured' => true,
                'status' => PublishStatus::Published->value,
                'sort_order' => $order,
            ]),
            'testimoni' => Testimonial::query()->create([
                'person_name' => "Wali {$order}",
                'person_role' => 'Wali murid',
                'summary' => 'Sekolahnya nyaman.',
                'consent_on_file' => true,
                'status' => PublishStatus::Published->value,
                'sort_order' => $order,
            ]),
            default => throw new InvalidArgumentException("Tabel tidak dikenal: {$table}"),
        };

        if ($unit !== null && ($row instanceof Facility || $row instanceof Testimonial)) {
            $row->units()->attach($unit->getKey());
        }

        $rows[] = $row;
    }

    return [$rows[0], $rows[1]];
}

/**
 * @return list<int>
 */
function sortOrders(Model ...$rows): array
{
    return array_map(
        static fn (Model $row): int => (int) $row->newQueryWithoutScopes()->whereKey($row->getKey())->value('sort_order'),
        array_values($rows),
    );
}

dataset('tabel urut-tarik', [
    'blok portal' => ['blok', ListPortalBlocks::class],
    'tanya jawab' => ['faq', ListFaqs::class],
    'fasilitas' => ['fasilitas', ListFacilities::class],
    'testimoni' => ['testimoni', ListTestimonials::class],
]);

it('menolak admin unit membuka resource blok portal', function (): void {
    $admin = portalBlockUser(Role::AdminUnit, false);

    expect($admin->can('viewAny', ContentBlock::class))->toBeFalse()
        ->and(PortalBlockResource::canViewAny())->toBeFalse();
});

it('mengizinkan yayasan membuka resource blok portal', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    expect($yayasan->can('viewAny', ContentBlock::class))->toBeTrue()
        ->and(PortalBlockResource::canViewAny())->toBeTrue();
});

it('mengubah urutan blok alasan dan urutan portal ikut berubah', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);

    $first = portalBlock(['title' => 'Alasan pertama', 'sort_order' => 10]);
    $second = portalBlock(['title' => 'Alasan kedua', 'sort_order' => 20]);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPortalBlock::class, ['record' => $first->getRouteKey()])
        ->fillForm(['sort_order' => 30])
        ->call('save')
        ->assertHasNoFormErrors();

    $titles = ContentBlock::query()
        ->whereNull('unit_id')
        ->where('block_type', 'reason')
        ->orderBy('sort_order')
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Alasan kedua', 'Alasan pertama'])
        ->and($second->refresh()->sort_order)->toBe(20);
});

it('editor mengajukan revisi dan blok terbit tidak berubah', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $block = portalBlock();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->assertSee('Ajukan perubahan')
        ->fillForm(['title' => 'Usulan editor'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('content_block', (int) $block->getKey())->first();

    expect($block->refresh()->title)->toBe('Judul terbit')
        ->and($revision?->status)->toBe(RevisionStatus::Submitted)
        ->and($revision?->revisable_type)->toBe('content_block')
        ->and($revision?->submitted_by)->toBe($editor->getKey())
        ->and($revision?->snapshotData()['attributes']['title'] ?? null)->toBe('Usulan editor');
});

it('menerapkan usulan blok portal setelah disetujui yayasan', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['title' => 'Usulan editor'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->actingAs($yayasan);

    app(ApproveRevision::class)->handle(
        ContentRevision::query()->forEntity('content_block', (int) $block->getKey())->firstOrFail(),
        $yayasan,
    );

    expect($block->refresh()->title)->toBe('Usulan editor')
        ->and($block->status)->toBe(PublishStatus::Published)
        ->and(portalBlockPhotos($block))->toBe(['Foto lama']);
});

it('blok baru buatan editor selalu draf', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(CreatePortalBlock::class)
        ->fillForm([
            'block_type' => 'reason',
            'title' => 'Blok usulan',
            'body' => 'Isi',
            'status' => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(ContentBlock::query()->where('title', 'Blok usulan')->firstOrFail()->status)
        ->toBe(PublishStatus::Draft);
});

it('yayasan tetap bisa membuat blok yang langsung terbit', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(CreatePortalBlock::class)
        ->fillForm([
            'block_type' => 'reason',
            'title' => 'Blok resmi',
            'body' => 'Isi',
            'status' => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(ContentBlock::query()->where('title', 'Blok resmi')->firstOrFail()->status)
        ->toBe(PublishStatus::Published);
});

it('editor tidak bisa menghapus blok terbit', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $block = portalBlock();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->assertActionHidden('delete');

    expect($editor->can('delete', $block))->toBeFalse()
        ->and($editor->can('deleteAny', ContentBlock::class))->toBeFalse()
        ->and($block->fresh()?->status)->toBe(PublishStatus::Published);
});

it('yayasan tetap bisa menghapus blok', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlock();

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->callAction('delete');

    expect($block->fresh())->toBeNull();
});

it('editor tidak bisa mengubah urutan', function (string $table, string $page): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    [$first, $second] = reorderRows($table);

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test($page)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect(sortOrders($first, $second))->toBe([10, 20]);
})->with('tabel urut-tarik');

it('yayasan mengubah urutan dan versi konten naik', function (string $table, string $page): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    [$first, $second] = reorderRows($table);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    $version = app(PageCache::class)->version();

    Livewire::test($page)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect(sortOrders($first, $second))->toBe([2, 1])
        ->and(app(PageCache::class)->version())->toBeGreaterThan($version);
})->with('tabel urut-tarik');

it('admin unit tidak bisa mengubah urutan konten bersama unit lain', function (string $table, string $page): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    [$first, $second] = reorderRows($table, $sdit, $sdit);

    // Baris pertama dipakai bersama TKIT: admin SDIT hanya boleh melihat (06 §1.5).
    assert($first instanceof Facility || $first instanceof Testimonial);
    $first->units()->attach($tkit->getKey());

    $admin = portalBlockUser(Role::AdminUnit, false);
    $admin->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test($page)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect(sortOrders($first, $second))->toBe([10, 20]);
})->with([
    'fasilitas' => ['fasilitas', ListFacilities::class],
    'testimoni' => ['testimoni', ListTestimonials::class],
]);

it('admin unit tetap bisa mengurutkan tanya jawab unitnya', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    [$first, $second] = reorderRows('faq', $sdit, $sdit);

    $admin = portalBlockUser(Role::AdminUnit, false);
    $admin->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(ListFaqs::class)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect(sortOrders($first, $second))->toBe([2, 1]);
});

it('yayasan tetap menyimpan langsung', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlock();

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['title' => 'Judul baru yayasan'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->forEntity('content_block', (int) $block->getKey())->first();

    expect($block->refresh()->title)->toBe('Judul baru yayasan')
        ->and($block->updated_by)->toBe($yayasan->getKey())
        ->and($revision?->status)->toBe(RevisionStatus::Approved);
});

it('editor tidak bisa mengganti foto blok terbit', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Foto usulan', 'block_image' => [portalBlockJpeg('baru.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(portalBlockPhotos($block))->toBe(['Foto lama']);
});

it('editor tidak bisa menghapus foto blok terbit', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->set('data.block_image', [])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(portalBlockPhotos($block))->toBe(['Foto lama']);
});

it('yayasan tetap bisa mengganti foto blok terbit', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Foto resmi', 'block_image' => [portalBlockJpeg('baru.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(portalBlockPhotos($block))->toBe(['Foto resmi']);
});

/**
 * @return list<string>
 */
function portalBlockMobilePhotos(ContentBlock $block): array
{
    return $block->fresh()
        ?->getMedia(MediaCollection::BLOCK_IMAGE_MOBILE)
        ->map(static fn ($media): string => (string) $media->getCustomProperty('alt'))
        ->values()
        ->all() ?? [];
}

it('menampilkan kolom gambar ponsel hanya untuk slide hero', function (): void {
    /** @var TestCase $this */
    $this->actingAs(portalBlockUser(Role::SuperAdmin, true));

    Livewire::test(CreatePortalBlock::class)
        ->fillForm(['block_type' => 'hero'])
        ->assertFormFieldVisible('block_image_mobile')
        ->fillForm(['block_type' => 'activity'])
        ->assertFormFieldHidden('block_image_mobile');
});

it('menampilkan kolom tautan untuk seksi identitas saja di antara teks seksi', function (): void {
    /** @var TestCase $this */
    $this->actingAs(portalBlockUser(Role::SuperAdmin, true));

    Livewire::test(CreatePortalBlock::class)
        ->fillForm(['block_type' => ContentBlock::TYPE_SECTION, 'label_small' => 'identitas'])
        ->assertFormFieldVisible('link_url')
        ->fillForm(['label_small' => 'alasan'])
        ->assertFormFieldHidden('link_url');
});

it('yayasan mengunggah gambar ponsel slide hero dengan alt yang sama', function (): void {
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Banner kejuaraan', 'block_image_mobile' => [UploadedFile::fake()->image('tegak.jpg', 1063, 1890)]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(portalBlockMobilePhotos($block))->toBe(['Banner kejuaraan'])
        ->and(portalBlockPhotos($block))->toHaveCount(1);
});

it('editor tidak bisa menambah gambar ponsel pada slide terbit', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $block = portalBlockWithPhoto();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Usulan', 'block_image_mobile' => [portalBlockJpeg('usulan.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(portalBlockMobilePhotos($block))->toBe([]);
});

it('gambar ponsel pada draf tetap ada setelah usulan disetujui', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlock(['block_type' => 'hero', 'status' => 'draft']);

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Banner draf', 'block_image_mobile' => [portalBlockJpeg('draf.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->actingAs($yayasan);

    app(ApproveRevision::class)->handle(
        ContentRevision::query()->forEntity('content_block', (int) $block->getKey())->firstOrFail(),
        $yayasan,
    );

    expect(portalBlockMobilePhotos($block))->toBe(['Banner draf']);
});

it('foto yang diunggah editor pada draf tetap ada setelah usulan disetujui', function (): void {
    $editor = portalBlockUser(Role::EditorKonten, true);
    $yayasan = portalBlockUser(Role::SuperAdmin, true);
    $block = portalBlock(['block_type' => 'hero', 'status' => 'draft']);

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_alt' => 'Foto draf', 'block_image' => [portalBlockJpeg('draf.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->actingAs($yayasan);

    app(ApproveRevision::class)->handle(
        ContentRevision::query()->forEntity('content_block', (int) $block->getKey())->firstOrFail(),
        $yayasan,
    );

    expect(portalBlockPhotos($block))->toBe(['Foto draf']);
});
