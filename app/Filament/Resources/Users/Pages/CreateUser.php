<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Access\Actions\AssignRoles;
use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Services\Audit;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Role/unit/all_units bukan mass-assignment biasa — lewat `AssignRoles`
     * (06 §7) dalam transaksi yang sama dengan pembuatan baris `users`,
     * agar pengguna tanpa role valid tidak pernah tersimpan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        try {
            return DB::transaction(function () use ($data, $actor): User {
                $user = new User;
                $user->fill([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'is_vendor' => (bool) ($data['is_vendor'] ?? false),
                    'updated_by' => $actor->getKey(),
                ]);
                $user->forceFill(['status' => 'active', 'created_by' => $actor->getKey()]);
                $user->save();

                /** @var list<int> $units */
                $units = array_map('intval', $data['units'] ?? []);

                app(AssignRoles::class)->handle(
                    $actor,
                    $user,
                    Role::from($data['role']),
                    $units,
                    (bool) ($data['all_units'] ?? false),
                );

                app(Audit::class)->record(
                    action: 'user.created',
                    actorId: (int) $actor->getKey(),
                    entityType: 'user',
                    entityId: (int) $user->getKey(),
                    after: ['name' => $user->name, 'email' => $user->email, 'role' => $data['role']],
                );

                return $user;
            });
        } catch (AuthorizationException $exception) {
            throw ValidationException::withMessages(['data.role' => $exception->getMessage()]);
        }
    }
}
