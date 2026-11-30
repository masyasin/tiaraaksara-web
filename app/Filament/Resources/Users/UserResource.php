<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Role;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kelola pengguna, role, dan scope (05 §2, FR-029, 06 §7).
 */
final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Sistem;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    /**
     * 06 §4 catatan 5: admin_unit hanya melihat `editor_konten` dalam
     * unitnya sendiri (peringkat lebih rendah, scope subset, bukan
     * `all_units`). Pemegang `all_units` melihat semua.
     *
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<User> $query */
        $query = parent::getEloquentQuery();
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($actor->all_units) {
            return $query;
        }

        $actorRank = $actor->highestRole()?->rank() ?? 0;
        $allowedRoles = collect(Role::cases())
            ->filter(fn (Role $role): bool => $role->rank() < $actorRank)
            ->map(fn (Role $role): string => $role->value)
            ->all();
        $scope = $actor->scopeUnitIds();

        return $query
            ->where('all_units', false)
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', $allowedRoles))
            ->whereHas('units', fn (Builder $q) => $q->whereIn('units.id', $scope))
            ->whereDoesntHave('units', fn (Builder $q) => $q->whereNotIn('units.id', $scope));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
