<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Models\ContentRevision;
use App\Filament\Forms\Components\ThemeColorPicker;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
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

/**
 * @return array{unit: Unit, admin: User, editor: User}
 */
function unitActors(): array
{
    $unit = Unit::factory()->create(['slug' => 'smkit']);
    $admin = User::factory()->create(['all_units' => false]);
    $admin->assignRole(Role::AdminUnit->value);
    $admin->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);

    $editor = User::factory()->create(['all_units' => false]);
    $editor->assignRole(Role::EditorKonten->value);
    $editor->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);

    return ['unit' => $unit, 'admin' => $admin, 'editor' => $editor];
}

it('menyimpan langsung dan mencatat revisi approved untuk penerbit', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['tagline' => 'Siap kerja, siap kuliah'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->refresh()->tagline)->toBe('Siap kerja, siap kuliah')
        ->and(ContentRevision::query()->where('status', 'approved')->count())->toBe(1)
        ->and(ContentRevision::query()->firstOrFail()->reviewed_by)->toBe($admin->getKey());
});

it('menyimpan program baru saat penerbit menyimpan halaman unit', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm([
            'programs' => [
                ['title' => 'Desain Komunikasi Visual', 'description' => 'Desain grafis dan konten digital.', 'tag' => 'DKV'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->programs()->where('title', 'Desain Komunikasi Visual')->exists())->toBeTrue();
});

it('mengajukan revisi tanpa mengubah konten terbit untuk editor', function (): void {
    ['unit' => $unit, 'editor' => $editor] = unitActors();
    $original = $unit->tagline;

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->assertSee('Ajukan perubahan')
        ->fillForm(['tagline' => 'Usulan editor'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->where('status', 'submitted')->firstOrFail();

    expect($unit->refresh()->tagline)->toBe($original)
        ->and($revision->submitted_by)->toBe($editor->getKey())
        ->and(data_get($revision->snapshot, 'attributes.tagline'))->toBe('Usulan editor');
});

it('tidak membuang warna tema tanpa isian saat halaman unit disimpan', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();
    $tema = [
        'brand' => '#1D5FA8', 'deep' => '#0E2D56', 'accent' => '#D4AF5F', 'soft' => '#ECF2EE',
        'brand_dark' => '#6EBEFB', 'soft_dark' => '#102637', 'accent_text' => '#C54F35',
    ];
    $unit->forceFill(['theme' => $tema])->save();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['theme.brand' => '#00706E'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->refresh()->theme)->toMatchArray([...$tema, 'brand' => '#00706E']);
});

it('membawa warna tema tanpa isian ke pengajuan editor', function (): void {
    ['unit' => $unit, 'editor' => $editor] = unitActors();
    $unit->forceFill(['theme' => [
        'brand' => '#1D5FA8', 'deep' => '#0E2D56', 'accent' => '#D4AF5F', 'soft' => '#ECF2EE',
        'brand_dark' => '#6EBEFB', 'soft_dark' => '#102637',
    ]])->save();

    /** @var TestCase $this */
    $this->actingAs($editor);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['tagline' => 'Usulan editor'])
        ->call('save')
        ->assertHasNoFormErrors();

    $revision = ContentRevision::query()->where('status', 'submitted')->firstOrFail();

    // Snapshot menyimpan atribut mentah: `theme` berupa string JSON.
    expect(json_decode((string) data_get($revision->snapshot, 'attributes.theme'), true))
        ->toMatchArray(['brand_dark' => '#6EBEFB', 'soft_dark' => '#102637']);
});

it('menolak URL SPMB unit dengan host di luar allowlist (T-020, SEC-012)', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['spmb_url' => 'https://evil.example.com/daftar'])
        ->call('save')
        ->assertHasFormErrors(['spmb_url']);

    expect($unit->refresh()->spmb_url)->toBeNull();
});

it('menerima URL SPMB unit dengan host TIARA_DOMAIN atau allowlist SPMB', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['spmb_url' => 'https://spmb.tiaraaksara.sch.id/'.$unit->slug])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->refresh()->spmb_url)->toBe('https://spmb.tiaraaksara.sch.id/'.$unit->slug);
});

it('daftar unit memakai label jenjang yang lazim dan warna status SPMB yang berbeda', function (): void {
    $sd = Unit::factory()->create(['slug' => 'sdit', 'level' => 'sd', 'spmb_status' => 'open']);
    $pesantren = Unit::factory()->create(['slug' => 'pesantren', 'level' => 'pesantren', 'spmb_status' => 'closed']);

    $yayasan = User::factory()->create(['all_units' => true]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    $warna = fn (string $state): Closure => fn (TextColumn $column): bool => $column->getColor($column->getState()) === $state;

    Livewire::test(ListUnits::class)
        ->assertTableColumnFormattedStateSet('level', 'SD', $sd)
        ->assertTableColumnFormattedStateSet('level', 'Pesantren', $pesantren)
        ->assertTableColumnExists('spmb_status', $warna('success'), $sd)
        ->assertTableColumnExists('spmb_status', $warna('gray'), $pesantren);
});

it('memperingatkan warna brand dengan kontras di bawah 4,5:1', function (): void {
    expect(ThemeColorPicker::contrastRatio('#D6563A', '#FFFFFF'))->toBeLessThan(ThemeColorPicker::MIN_CONTRAST)
        ->and(ThemeColorPicker::contrastRatio('#C54F35', '#FFFFFF'))->toBeGreaterThanOrEqual(ThemeColorPicker::MIN_CONTRAST)
        ->and(ThemeColorPicker::contrastRatio('#1D5FA8', '#FFFFFF'))->toBeGreaterThan(ThemeColorPicker::MIN_CONTRAST);
});

it('menampilkan alamat halaman jenjang, bukan subdomain (ADR-009)', function (): void {
    ['unit' => $unit, 'admin' => $admin] = unitActors();

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->assertSee('Alamat halaman')
        ->assertDontSee('Subdomain')
        ->assertFormSet(['slug' => '/smk']);
});
