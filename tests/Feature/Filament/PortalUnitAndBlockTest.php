<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Filament\Resources\PortalBlocks\Pages\CreatePortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\EditPortalBlock;
use App\Filament\Resources\PortalBlocks\Pages\ListPortalBlocks;
use App\Filament\Resources\Revisions\Tables\RevisionsTable;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

function portalAdmin(Role $role = Role::SuperAdmin): User
{
    $user = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $user->assignRole($role->value);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function unitPageInput(): array
{
    return [
        'head_greeting' => 'Assalamu’alaikum, selamat datang.',
        'vision' => 'Generasi qurani yang mandiri.',
        'missions' => ['Membiasakan adab.', 'Menumbuhkan literasi.'],
        'graduate_profile' => ['Hafal juz 30.'],
        'subjects' => ['Tahfiz', 'Matematika'],
        'extracurriculars' => [['name' => 'Pramuka', 'type' => 'wajib']],
    ];
}

/**
 * Repeater sederhana menyimpan tiap baris di bawah kunci field-nya.
 *
 * @return array<string, mixed>
 */
function unitPageForm(): array
{
    $data = unitPageInput();

    foreach (['missions', 'graduate_profile', 'subjects'] as $key) {
        $data[$key] = array_map(static fn (string $value): array => ['value' => $value], $data[$key]);
    }

    return $data;
}

it('menyimpan isi halaman unit yang baru', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    $repeaterFake = Repeater::fake();

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(unitPageForm())
        ->call('save')
        ->assertHasNoFormErrors();

    $repeaterFake();

    $unit->refresh();

    foreach (unitPageInput() as $key => $value) {
        expect($unit->getAttribute($key))->toEqual($value);
    }
});

it('membawa isi halaman unit lewat usulan editor sampai disetujui', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin(Role::EditorKonten));

    $repeaterFake = Repeater::fake();

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(unitPageForm())
        ->call('save')
        ->assertHasNoFormErrors();

    $repeaterFake();

    expect($unit->refresh()->vision)->toBeNull();

    $yayasan = portalAdmin();
    $this->actingAs($yayasan);
    app(ApproveRevision::class)->handle(ContentRevision::query()->firstOrFail(), $yayasan);

    $unit->refresh();

    foreach (unitPageInput() as $key => $value) {
        expect($unit->getAttribute($key))->toEqual($value);
    }
});

it('menyimpan teks seksi khusus satu jenjang dan tetap menampilkannya', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(CreatePortalBlock::class)
        ->fillForm([
            'block_type' => 'section',
            'label_small' => 'fasilitas',
            'unit_id' => $unit->getKey(),
            'title' => 'Fasilitas SDIT',
            'status' => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $block = ContentBlock::query()->where('title', 'Fasilitas SDIT')->firstOrFail();

    expect($block->unit_id)->toBe($unit->getKey())
        ->and($block->label_small)->toBe('fasilitas');

    Livewire::test(ListPortalBlocks::class)->assertCanSeeTableRecords([$block]);

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->assertFormSet(['label_small' => 'fasilitas', 'unit_id' => $unit->getKey()])
        ->fillForm(['title' => 'Fasilitas kami'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($block->refresh()->title)->toBe('Fasilitas kami')
        ->and($block->label_small)->toBe('fasilitas')
        ->and($block->unit_id)->toBe($unit->getKey());
});

it('menyunting pengantar keseharian jenjang yang ditanam seeder', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $block = ContentBlock::query()->create([
        'unit_id' => $unit->getKey(), 'block_type' => 'section', 'label_small' => 'keseharian',
        'title' => 'Pengantar jadwal', 'status' => 'published', 'sort_order' => 2,
    ]);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['title' => 'Sehari di SDIT'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($block->refresh()->title)->toBe('Sehari di SDIT')
        ->and($block->label_small)->toBe('keseharian');
});

it('menyimpan jenis blok baru', function (array $form, array $expected): void {
    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(CreatePortalBlock::class)
        ->fillForm(['title' => 'Blok baru', ...$form])
        ->call('create')
        ->assertHasNoFormErrors();

    $block = ContentBlock::query()->firstOrFail();

    foreach ($expected as $key => $value) {
        expect($block->getAttribute($key))->toBe($value);
    }
})->with([
    'mitra' => [
        ['block_type' => 'partner', 'label_small' => 'ptn', 'link_url' => 'https://ui.ac.id'],
        ['label_small' => 'ptn', 'link_url' => 'https://ui.ac.id', 'unit_id' => null],
    ],
    'kurikulum' => [
        ['block_type' => 'curriculum', 'body' => 'Kurikulum Merdeka'],
        ['body' => 'Kurikulum Merdeka', 'label_small' => null],
    ],
    'video' => [
        ['block_type' => 'video', 'label_small' => 'dQw4w9WgXcQ'],
        ['label_small' => 'dQw4w9WgXcQ'],
    ],
    'hero bertombol' => [
        ['block_type' => 'hero', 'link_url' => '/spmb', 'link_label' => 'Informasi SPMB'],
        ['link_url' => '/spmb', 'link_label' => 'Informasi SPMB'],
    ],
]);

it('menolak isian jenis blok baru yang tidak sah', function (array $form, string $field): void {
    /** @var TestCase $this */
    $this->actingAs(portalAdmin(Role::EditorKonten));

    Livewire::test(CreatePortalBlock::class)
        ->fillForm(['title' => 'Blok', ...$form])
        ->call('create')
        ->assertHasFormErrors([$field]);

    expect(ContentBlock::query()->count())->toBe(0);
})->with([
    'tautan javascript' => [['block_type' => 'partner', 'label_small' => 'ptn', 'link_url' => 'javascript:alert(1)'], 'link_url'],
    'mitra tanpa kelompok' => [['block_type' => 'partner'], 'label_small'],
    'id video salah' => [['block_type' => 'video', 'label_small' => 'https://youtu.be/x'], 'label_small'],
    'seksi tanpa kunci' => [['block_type' => 'section'], 'label_small'],
]);

it('melepas unit saat blok seksi diganti jenisnya', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $block = ContentBlock::query()->create([
        'unit_id' => $unit->getKey(), 'block_type' => 'section', 'label_small' => 'fasilitas',
        'title' => 'Blok', 'status' => 'draft', 'sort_order' => 1,
    ]);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(EditPortalBlock::class, ['record' => $block->getRouteKey()])
        ->fillForm(['block_type' => 'reason'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($block->refresh()->unit_id)->toBeNull();
});

it('melabeli jenis blok baru di daftar', function (string $type, string $label): void {
    $block = ContentBlock::query()->create([
        'unit_id' => null, 'block_type' => $type, 'title' => 'Blok', 'status' => 'draft', 'sort_order' => 1,
    ]);

    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(ListPortalBlocks::class)->assertTableColumnFormattedStateSet('block_type', $label, $block);
})->with([
    ['section', 'Teks seksi'],
    ['partner', 'Mitra'],
    ['curriculum', 'Kurikulum'],
    ['video', 'Video'],
    ['reason', 'Alasan memilih'],
]);

it('memberi label setiap jenis konten di daftar persetujuan', function (): void {
    expect(array_keys(RevisionsTable::typeLabels()))
        ->toEqualCanonicalizing(array_keys(ContentRevision::MORPH_MAP));
});

it('menyunting panel lembaga terkait: alamat website dan teks tombolnya', function (): void {
    /** @var TestCase $this */
    $this->actingAs(portalAdmin());

    Livewire::test(CreatePortalBlock::class)
        ->fillForm([
            'block_type' => 'section',
            'label_small' => 'lembaga-terkait',
            'title' => 'Pondok Pesantren',
            'status' => 'published',
        ])
        ->assertFormFieldVisible('link_url')
        ->assertFormFieldVisible('link_label')
        ->fillForm(['link_url' => 'https://contoh.sch.id', 'link_label' => 'Kunjungi Website Pesantren'])
        ->call('create')
        ->assertHasNoFormErrors();

    $block = ContentBlock::query()->where('title', 'Pondok Pesantren')->firstOrFail();

    expect($block->link_url)->toBe('https://contoh.sch.id')
        ->and($block->link_label)->toBe('Kunjungi Website Pesantren');
});
