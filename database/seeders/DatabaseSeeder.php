<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessSeeder::class);

        // Akun contoh hanya untuk pengembangan lokal; produksi memakai
        // pembuatan akun awal di T-039.
        if (! app()->environment('local')) {
            return;
        }

        $user = User::factory()->create([
            'name' => 'Super Admin Lokal',
            'email' => 'admin@tiara.test',
            'all_units' => true,
        ]);

        $user->assignRole(Role::SuperAdmin->value);
    }
}
