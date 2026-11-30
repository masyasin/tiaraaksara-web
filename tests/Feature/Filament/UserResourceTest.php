<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Unit;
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

it('super_admin membuat pengguna baru dengan role dan unit', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $unit = Unit::factory()->create(['slug' => 'sdit']);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Admin SDIT',
            'email' => 'admin.sdit@tiara.test',
            'password' => 'PasswordAwal123!',
            'role' => Role::AdminUnit->value,
            'units' => [$unit->getKey()],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::query()->where('email', 'admin.sdit@tiara.test')->firstOrFail();

    expect($created->hasRole(Role::AdminUnit->value))->toBeTrue()
        ->and($created->scopeUnitIds())->toBe([$unit->getKey()])
        ->and($created->must_change_password)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.created')->where('entity_id', $created->getKey())->exists())->toBeTrue();
});

it('admin_unit hanya dapat membuat editor_konten di unitnya sendiri (06 §4 catatan 5)', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);

    $adminSdit = User::factory()->create(['must_change_password' => false]);
    $adminSdit->assignRole(Role::AdminUnit->value);
    $adminSdit->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Editor TKIT',
            'email' => 'editor.tkit@tiara.test',
            'password' => 'PasswordAwal123!',
            'role' => Role::EditorKonten->value,
            'units' => [$tkit->getKey()],
        ])
        ->call('create')
        ->assertHasFormErrors();

    expect(User::query()->where('email', 'editor.tkit@tiara.test')->exists())->toBeFalse();
});

it('menonaktifkan pengguna lewat aksi tabel UserResource', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    Livewire::test(ListUsers::class)
        ->callTableAction('deactivate', $target);

    expect($target->refresh()->status)->toBe('suspended');
});

it('editor_konten tidak dapat mengakses UserResource', function (): void {
    $editor = User::factory()->create(['must_change_password' => false]);
    $editor->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($editor);

    expect(UserResource::canViewAny())->toBeFalse();
});

it('mengubah role lewat form edit memanggil AssignRoles dan mencatat audit', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $target = User::factory()->create(['must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);
    $target->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['role' => Role::AdminUnit->value, 'units' => [$unit->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->refresh()->hasRole(Role::AdminUnit->value))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.roles_changed')->exists())->toBeTrue();
});

/**
 * Temuan review keamanan: admin mereset password pengguna lain tidak boleh
 * membebaskan kewajiban ganti password (hook generik di User::booted()
 * mengasumsikan pemilik akun yang mengganti password sendiri), sesi lama
 * target harus dicabut (SEC-024), dan audit harus mencatat **admin**
 * sebagai pelaku dengan aksi yang jelas-jelas beda dari ganti password
 * sendiri.
 */
it('admin mereset password pengguna lain memaksa ganti password, mencabut sesi, dan mencatat audit dengan pelaku admin', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    DB::table('sessions')->insert([
        'id' => 'sesi-target',
        'user_id' => $target->getKey(),
        'ip_address' => '127.0.0.1',
        'user_agent' => 'uji',
        'payload' => base64_encode('x'),
        'last_activity' => now()->timestamp,
    ]);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['password' => 'PasswordBaruDariAdmin123!'])
        ->call('save')
        ->assertHasNoFormErrors();

    $log = AuditLog::query()->where('action', 'user.updated')->where('entity_id', $target->getKey())->firstOrFail();

    expect($target->refresh()->must_change_password)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $target->getKey())->exists())->toBeFalse()
        ->and($log->actor_id)->toBe((int) $superAdmin->getKey())
        ->and($log->after_data['password_changed'] ?? null)->toBeTrue();
});

it('mengubah email pengguna lewat form edit mencatat audit user.updated dengan pelaku admin', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $target = User::factory()->create(['email' => 'lama@tiara.test', 'all_units' => true, 'must_change_password' => false]);
    $target->assignRole(Role::EditorKonten->value);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['email' => 'baru@tiara.test'])
        ->call('save')
        ->assertHasNoFormErrors();

    $log = AuditLog::query()->where('action', 'user.updated')->where('entity_id', $target->getKey())->firstOrFail();

    expect($target->refresh()->email)->toBe('baru@tiara.test')
        ->and($log->actor_id)->toBe((int) $superAdmin->getKey())
        ->and($log->before_data['email'] ?? null)->toBe('lama@tiara.test')
        ->and($log->after_data['email'] ?? null)->toBe('baru@tiara.test');
});
