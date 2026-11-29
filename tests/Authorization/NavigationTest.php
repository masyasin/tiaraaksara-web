<?php

declare(strict_types=1);

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Role;
use App\Filament\Pages\Dashboard;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

it('menampilkan beranda untuk semua role dan menolaknya tanpa role', function (): void {
    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['must_change_password' => false]);
        $user->assignRole($role->value);

        /** @var TestCase $this */
        $this->actingAs($user);

        expect(Dashboard::canAccess())->toBeTrue();
    }

    $tanpaRole = User::factory()->create(['must_change_password' => false]);

    /** @var TestCase $this */
    $this->actingAs($tanpaRole);

    expect(Dashboard::canAccess())->toBeFalse();
});

it('memakai grup menu baku 06 §5', function (): void {
    $groups = array_map(
        static fn (mixed $group): string => is_string($group) ? $group : (string) $group->getLabel(),
        Filament::getPanel('admin')->getNavigationGroups(),
    );

    expect($groups)->toBe(NavigationGroup::labels())
        ->and(NavigationGroup::labels())->toBe(['Konten', 'Persetujuan', 'Pengaturan', 'Sistem']);
});
