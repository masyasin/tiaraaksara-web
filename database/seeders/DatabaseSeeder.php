<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessSeeder::class);
        $this->call(UnitSeeder::class);
        $this->call(SettingsSeeder::class);
        $this->call(PrototypeContentSeeder::class);
        $this->call(PrototypeMediaSeeder::class);
        $this->call(PortalContentSeeder::class);
        $this->call(PesantrenProfileSeeder::class);

        // Data demo hanya local/staging (04 §8); produksi memakai akun awal T-039.
        if (app()->environment(['local', 'staging'])) {
            $this->call(DemoSeeder::class);
        }

        if (! app()->environment('local')) {
            return;
        }

        // WithoutModelEvents menonaktifkan User::creating() — public_id
        // perlu diisi manual di sini.
        $user = User::query()->firstOrNew(['email' => 'admin@tiara.test']);

        if (! $user->exists) {
            $user->public_id = (string) Str::ulid();
        }

        $user->fill([
            'name' => 'Super Admin Lokal',
            'password' => 'TiaraAksara2026!',
            'all_units' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ])->save();

        $user->syncRoles([Role::SuperAdmin->value]);
    }
}
