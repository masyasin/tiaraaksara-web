<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Models\ContentBlock;
use App\Filament\Resources\PortalBlocks\Pages\EditPortalBlock;
use App\Filament\Resources\PortalBlocks\PortalBlockResource;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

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

    $first = ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Alasan pertama',
        'body' => 'Isi pertama',
        'status' => 'published',
        'sort_order' => 10,
    ]);
    $second = ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Alasan kedua',
        'body' => 'Isi kedua',
        'status' => 'published',
        'sort_order' => 20,
    ]);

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
