<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Domain\Access\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Form pengguna (05 §2 `UserResource`, FR-029). Field `role`/`units`/
 * `all_units` bukan atribut model langsung — dibaca manual di
 * `CreateUser`/`EditUser` dan diteruskan ke `AssignRoles` (06 §7), bukan
 * disimpan lewat mass-assignment biasa.
 */
final class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label('Email')
                            ->required()
                            ->email()
                            ->unique(table: 'users', column: 'email', ignoreRecord: true)
                            ->maxLength(150),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (?User $record): bool => $record === null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(12)
                            ->helperText(fn (?User $record): string => $record === null
                                ? 'Pengguna wajib ganti password saat login pertama.'
                                : 'Kosongkan bila tidak ingin mengganti password.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Role & akses')
                    ->description('Perubahan di sini melalui AssignRoles (06 §7) — bukan disimpan langsung.')
                    ->schema([
                        Select::make('role')
                            ->label('Role')
                            ->options(self::assignableRoleOptions())
                            ->required()
                            ->live()
                            ->native(false),
                        Toggle::make('is_vendor')
                            ->label('Akun vendor (SEC-020)')
                            ->visible(fn (): bool => self::actorIsSuperAdmin())
                            ->helperText('Akun Sintech per orang; tidak dihitung pada syarat minimal Super Admin aktif (06 §7.3).'),
                        Toggle::make('all_units')
                            ->label('Semua unit (konten yayasan)')
                            ->live()
                            ->visible(fn (): bool => self::actorCanGrantAllUnits())
                            ->helperText('06 §7.2: hanya Super Admin/Admin Yayasan yang dapat memberi akses semua unit.')
                            ->columnSpanFull(),
                        Select::make('units')
                            ->label('Unit')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->options(fn (): array => self::assignableUnitOptions())
                            ->visible(fn (Get $get): bool => ! $get('all_units'))
                            ->required(fn (Get $get): bool => ! $get('all_units'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function assignableRoleOptions(): array
    {
        $actor = auth()->user();
        $actorRole = $actor instanceof User ? $actor->highestRole() : null;

        if ($actorRole === null) {
            return [];
        }

        return collect(Role::cases())
            ->filter(fn (Role $role): bool => $actorRole === Role::SuperAdmin || $role->rank() < $actorRole->rank())
            ->mapWithKeys(fn (Role $role): array => [$role->value => $role->label()])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function assignableUnitOptions(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return [];
        }

        $query = Unit::query()->orderBy('sort_order');

        if (! $actor->all_units) {
            $query->whereKey($actor->scopeUnitIds());
        }

        $options = [];

        foreach ($query->pluck('short_name', 'id')->all() as $id => $label) {
            $options[(int) $id] = (string) $label;
        }

        return $options;
    }

    /**
     * 06 §7.2: hanya super_admin/admin_yayasan memberi `all_units` — bukan
     * `$actor->all_units` (status akses aktor sendiri), tapi role-nya.
     */
    private static function actorCanGrantAllUnits(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && ($actor->highestRole()?->isYayasanWide() ?? false);
    }

    private static function actorIsSuperAdmin(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && $actor->highestRole() === Role::SuperAdmin;
    }
}
