<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Access\Actions\AssignRoles;
use App\Domain\Access\Enums\Role;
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

        try {
            DB::transaction(function () use ($record, $data, $actor): void {
                $fill = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'is_vendor' => (bool) ($data['is_vendor'] ?? false),
                    'updated_by' => $actor->getKey(),
                ];

                if (filled($data['password'] ?? null)) {
                    $fill['password'] = $data['password'];
                }

                $record->fill($fill)->save();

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

        return $record;
    }
}
