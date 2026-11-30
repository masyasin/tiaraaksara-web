<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Domain\Access\Actions\DeactivateUser;
use App\Domain\Access\Actions\ReactivateUser;
use App\Domain\Access\Actions\ResetUserMfa;
use App\Domain\Access\Enums\Role;
use App\Domain\Access\Services\SessionRevoker;
use App\Domain\Audit\Services\Audit;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Role::tryFrom($state)?->label() ?? $state),
                TextColumn::make('units.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder(fn (User $record): string => $record->all_units ? 'Semua unit' : '—'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'active' ? 'Aktif' : 'Nonaktif')
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger'),
                IconColumn::make('is_vendor')
                    ->label('Vendor')
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label('Login terakhir')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->placeholder('Belum pernah')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options(array_combine(
                        array_map(static fn (Role $role): string => $role->value, Role::cases()),
                        array_map(static fn (Role $role): string => $role->label(), Role::cases()),
                    ))
                    ->query(function (Builder $query, array $data): Builder {
                        if (! filled($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', (string) $data['value']));
                    }),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(['active' => 'Aktif', 'suspended' => 'Nonaktif']),
                TernaryFilter::make('is_vendor')
                    ->label('Vendor')
                    ->placeholder('Semua'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Nonaktifkan')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->status === 'active' && self::actor()->can('update', $record))
                    ->action(function (User $record): void {
                        try {
                            app(DeactivateUser::class)->handle(self::actor(), $record);
                        } catch (AuthorizationException $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();

                            return;
                        }

                        Notification::make()->title('Pengguna dinonaktifkan.')->success()->send();
                    }),
                Action::make('reactivate')
                    ->label('Aktifkan')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->status === 'suspended' && self::actor()->can('update', $record))
                    ->action(function (User $record): void {
                        app(ReactivateUser::class)->handle(self::actor(), $record);

                        Notification::make()->title('Pengguna diaktifkan kembali.')->success()->send();
                    }),
                Action::make('resetMfa')
                    ->label('Reset MFA')
                    ->color('warning')
                    ->schema([
                        TextInput::make('current_password')
                            ->label('Password Anda')
                            ->password()
                            ->revealable()
                            ->required(),
                    ])
                    ->visible(fn (User $record): bool => self::actor()->can('resetMultiFactorAuthentication', $record))
                    ->action(function (array $data, User $record): void {
                        if (! Hash::check((string) $data['current_password'], (string) self::actor()->password)) {
                            throw ValidationException::withMessages([
                                'current_password' => 'Password tidak sesuai.',
                            ]);
                        }

                        app(ResetUserMfa::class)->handle(self::actor(), $record);

                        Notification::make()->title('MFA pengguna direset.')->success()->send();
                    }),
                Action::make('revokeSessions')
                    ->label('Cabut sesi')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => self::actor()->can('update', $record))
                    ->action(function (User $record): void {
                        $count = app(SessionRevoker::class)->forUser((int) $record->getKey());

                        app(Audit::class)->record(
                            action: 'user.sessions_revoked',
                            actorId: (int) self::actor()->getKey(),
                            entityType: 'user',
                            entityId: (int) $record->getKey(),
                            after: ['count' => $count],
                        );

                        Notification::make()->title("Mencabut {$count} sesi.")->success()->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada pengguna');
    }

    private static function actor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
