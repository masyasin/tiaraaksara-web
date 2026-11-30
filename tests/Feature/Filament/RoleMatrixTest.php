<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Filament\Pages\RoleMatrix;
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

it('menampilkan matriks role sesuai Role::permissions()', function (): void {
    $yayasan = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $yayasan->assignRole(Role::AdminYayasan->value);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(RoleMatrix::class)
        ->assertOk();

    $matrix = (new RoleMatrix)->roles();

    expect($matrix[Role::EditorKonten->value]['permissions'])->toContain(Permission::ContentCreate->value)
        ->and($matrix[Role::EditorKonten->value]['permissions'])->not->toContain(Permission::ContentPublish->value)
        ->and($matrix[Role::SuperAdmin->value]['permissions'])->toContain(Permission::UserDelete->value);
});

it('editor_konten tidak dapat mengakses RoleMatrix (role.view)', function (): void {
    $editor = User::factory()->create(['must_change_password' => false]);
    $editor->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($editor);

    expect(RoleMatrix::canAccess())->toBeFalse();
});
