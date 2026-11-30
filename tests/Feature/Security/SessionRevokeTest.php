<?php

declare(strict_types=1);

use App\Domain\Access\Actions\DeactivateUser;
use App\Domain\Access\Enums\Role;
use App\Domain\Access\Services\SessionRevoker;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

function fakeSession(int $userId, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'uji',
        'payload' => base64_encode('x'),
        'last_activity' => now()->timestamp,
    ]);
}

it('menghapus seluruh sesi satu pengguna (SEC-024)', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();

    fakeSession($user->getKey(), 'sesi-a');
    fakeSession($user->getKey(), 'sesi-b');
    fakeSession($other->getKey(), 'sesi-c');

    $removed = app(SessionRevoker::class)->forUser((int) $user->getKey());

    expect($removed)->toBe(2)
        ->and(DB::table('sessions')->where('user_id', $user->getKey())->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->getKey())->count())->toBe(1);
});

it('perintah darurat tiara:revoke-sessions --all menghapus semua sesi', function (): void {
    $a = User::factory()->create();
    $b = User::factory()->create();

    fakeSession($a->getKey(), 'sesi-a');
    fakeSession($b->getKey(), 'sesi-b');

    /** @var TestCase $this */
    $this->artisan('tiara:revoke-sessions', ['--all' => true])->assertSuccessful();

    expect(DB::table('sessions')->count())->toBe(0);
});

it('tiara:revoke-sessions {user} menghapus sesi satu pengguna saja', function (): void {
    $a = User::factory()->create();
    $b = User::factory()->create();

    fakeSession($a->getKey(), 'sesi-a');
    fakeSession($b->getKey(), 'sesi-b');

    /** @var TestCase $this */
    $this->artisan('tiara:revoke-sessions', ['user' => $a->getKey()])->assertSuccessful();

    expect(DB::table('sessions')->where('user_id', $a->getKey())->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $b->getKey())->count())->toBe(1);
});

it('menonaktifkan pengguna menghapus semua sesinya (SEC-024)', function (): void {
    [$unit, $admin, $target] = deactivationActors();

    fakeSession($target->getKey(), 'sesi-target');

    app(DeactivateUser::class)->handle($admin, $target);

    expect(DB::table('sessions')->where('user_id', $target->getKey())->count())->toBe(0)
        ->and($target->refresh()->status)->toBe('suspended');
});

/**
 * @return array{0: Unit, 1: User, 2: User}
 */
function deactivationActors(): array
{
    $unit = Unit::factory()->create(['slug' => 'sdit']);

    $admin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $admin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);
    $target->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);

    return [$unit, $admin, $target];
}
