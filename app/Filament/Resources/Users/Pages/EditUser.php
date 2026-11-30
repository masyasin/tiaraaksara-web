<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Access\Actions\AssignRoles;
use App\Domain\Access\Enums\Role;
use App\Domain\Access\Services\SessionRevoker;
use App\Domain\Audit\Services\Audit;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord();

        $data['role'] = $record->highestRole()?->value;
        $data['units'] = $record->scopeUnitIds();
        $data['all_units'] = (bool) $record->all_units;
        $data['password'] = null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        $before = ['name' => $record->name, 'email' => $record->email];
        $passwordChanged = filled($data['password'] ?? null);

        try {
            DB::transaction(function () use ($record, $data, $actor, $passwordChanged): void {
                $fill = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'is_vendor' => (bool) ($data['is_vendor'] ?? false),
                    'updated_by' => $actor->getKey(),
                ];

                if ($passwordChanged) {
                    $fill['password'] = $data['password'];
                }

                $record->fill($fill)->save();

                if ($passwordChanged) {
                    // Temuan review keamanan: `User::booted()` punya hook
                    // `updating` yang mengasumsikan pemilik akun sendiri
                    // yang mengganti password dan selalu membersihkan
                    // `must_change_password` — tidak berlaku untuk reset
                    // oleh admin (06 §7, SEC-024). Dipaksa di save terpisah
                    // setelah password tersimpan agar `isDirty('password')`
                    // pada hook itu sudah false dan tidak menimpa balik.
                    $record->forceFill(['must_change_password' => true])->save();
                }

                $units = array_map('intval', $data['units'] ?? []);
                $allUnits = (bool) ($data['all_units'] ?? false);
                $role = Role::from($data['role']);

                $unchanged = $record->highestRole() === $role
                    && (bool) $record->all_units === $allUnits
                    && $record->scopeUnitIds() === array_values(array_unique($units));

                // Hindari memanggil AssignRoles (dan menulis audit
                // scope_changed) bila role/unit sama sekali tidak diubah
                // — hanya bidang lain (nama, email, dst.) yang disimpan.
                if (! $unchanged) {
                    app(AssignRoles::class)->handle($actor, $record, $role, $units, $allUnits);
                }
            });
        } catch (AuthorizationException $exception) {
            throw ValidationException::withMessages(['data.role' => $exception->getMessage()]);
        }

        if ($passwordChanged) {
            // SEC-024: password pengguna lain diganti admin → cabut semua
            // sesi lama target, bukan hanya sesi aktor.
            app(SessionRevoker::class)->forUser((int) $record->getKey());
        }

        $after = ['name' => $record->name, 'email' => $record->email];
        $identityChanged = $before['name'] !== $after['name'] || $before['email'] !== $after['email'];

        if ($passwordChanged) {
            $before['password_changed'] = false;
            $after['password_changed'] = true;
        }

        if ($identityChanged || $passwordChanged) {
            // Dicatat eksplisit dengan pelaku admin (bukan diandalkan dari
            // `AuthEventSubscriber::handleUserUpdated()`, yang selalu
            // memakai id baris yang disimpan sebagai pelaku — salah untuk
            // perubahan nama/email/password yang dilakukan admin terhadap
            // akun lain). Nama aksi `user.updated` dipakai sesuai taksonomi
            // 09 §6 — tanpa nilai password (SEC-013).
            app(Audit::class)->record(
                action: 'user.updated',
                actorId: (int) $actor->getKey(),
                entityType: 'user',
                entityId: (int) $record->getKey(),
                before: $before,
                after: $after,
            );
        }

        return $record;
    }
}
