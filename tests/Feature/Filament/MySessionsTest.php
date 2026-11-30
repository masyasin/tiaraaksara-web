<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Filament\Pages\MySessions;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

it('menampilkan dan mencabut sesi lain milik sendiri, tetap menyisakan sesi sekarang', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($user);

    $component = Livewire::test(MySessions::class);

    $currentId = session()->getId();

    DB::table('sessions')->insert([
        [
            'id' => $currentId,
            'user_id' => $user->getKey(),
            'ip_address' => '10.0.0.9',
            'user_agent' => 'uji-sesi-sekarang',
            'payload' => base64_encode('x'),
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'sesi-lama',
            'user_id' => $user->getKey(),
            'ip_address' => '10.0.0.1',
            'user_agent' => 'uji',
            'payload' => base64_encode('x'),
            'last_activity' => now()->subHour()->timestamp,
        ],
    ]);

    $component->call('revoke', 'sesi-lama');

    expect(DB::table('sessions')->where('id', 'sesi-lama')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', $currentId)->exists())->toBeTrue();
});

it('tidak dapat mencabut sesi yang sedang dipakai', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($user);

    $component = Livewire::test(MySessions::class);
    $currentId = session()->getId();

    DB::table('sessions')->insert([
        'id' => $currentId,
        'user_id' => $user->getKey(),
        'ip_address' => '10.0.0.9',
        'user_agent' => 'uji-sesi-sekarang',
        'payload' => base64_encode('x'),
        'last_activity' => now()->timestamp,
    ]);

    $component->call('revoke', $currentId);

    expect(DB::table('sessions')->where('id', $currentId)->exists())->toBeTrue();
});

it('tidak dapat mencabut sesi milik pengguna lain', function (): void {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::EditorKonten->value);
    $other = User::factory()->create();

    DB::table('sessions')->insert([
        'id' => 'sesi-orang-lain',
        'user_id' => $other->getKey(),
        'ip_address' => '10.0.0.2',
        'user_agent' => 'uji',
        'payload' => base64_encode('x'),
        'last_activity' => now()->timestamp,
    ]);

    /** @var TestCase $this */
    $this->actingAs($user);

    Livewire::test(MySessions::class)->call('revoke', 'sesi-orang-lain');

    expect(DB::table('sessions')->where('id', 'sesi-orang-lain')->exists())->toBeTrue();
});
