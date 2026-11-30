<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Enums\Role;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Matriks role × permission, baca-saja (05 §2, 06 §4). Sumber data
 * `Role::permissions()` langsung — bukan salinan — supaya matriks yang
 * ditampilkan selalu sama dengan yang ditegakkan `AccessSeeder`.
 */
final class RoleMatrix extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Peran & Hak Akses';

    protected static ?string $title = 'Peran & Hak Akses';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Sistem;

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.role-matrix';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(Permission::RoleView->value);
    }

    /**
     * @return array<string, array{label: string, permissions: list<string>}>
     */
    public function roles(): array
    {
        return collect(Role::cases())
            ->mapWithKeys(fn (Role $role): array => [
                $role->value => [
                    'label' => $role->label(),
                    'permissions' => collect($role->permissions())
                        ->map(fn (Permission $permission): string => $permission->value)
                        ->all(),
                ],
            ])
            ->all();
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return Permission::cases();
    }
}
