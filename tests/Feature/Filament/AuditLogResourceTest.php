<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

it('admin_unit SDIT hanya melihat event unit SDIT tanpa auth.* orang lain (06 §4 catatan 6)', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);

    $adminSdit = User::factory()->create(['must_change_password' => false]);
    $adminSdit->assignRole(Role::AdminUnit->value);
    $adminSdit->units()->attach($sdit->getKey(), ['created_by' => null, 'created_at' => now()]);

    $otherUser = User::factory()->create();

    $sditLog = AuditLog::query()->create([
        'actor_id' => $otherUser->getKey(),
        'action' => 'content.approved',
        'entity_type' => 'faq',
        'entity_id' => 1,
        'unit_id' => $sdit->getKey(),
    ]);
    $tkitLog = AuditLog::query()->create([
        'actor_id' => $otherUser->getKey(),
        'action' => 'content.approved',
        'entity_type' => 'faq',
        'entity_id' => 2,
        'unit_id' => $tkit->getKey(),
    ]);
    $ownAuthLog = AuditLog::query()->create([
        'actor_id' => $adminSdit->getKey(),
        'action' => 'auth.login',
        'entity_type' => 'user',
        'entity_id' => $adminSdit->getKey(),
        'unit_id' => null,
    ]);
    $otherAuthLog = AuditLog::query()->create([
        'actor_id' => $otherUser->getKey(),
        'action' => 'auth.login',
        'entity_type' => 'user',
        'entity_id' => $otherUser->getKey(),
        'unit_id' => null,
    ]);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    $visibleIds = AuditLogResource::getEloquentQuery()->pluck('id')->all();

    expect($visibleIds)->toContain($sditLog->getKey())
        ->and($visibleIds)->toContain($ownAuthLog->getKey())
        ->and($visibleIds)->not->toContain($tkitLog->getKey())
        ->and($visibleIds)->not->toContain($otherAuthLog->getKey());
});

it('super_admin melihat semua event tanpa batasan', function (): void {
    $superAdmin = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $superAdmin->assignRole(Role::SuperAdmin->value);

    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $other = User::factory()->create();

    $log = AuditLog::query()->create([
        'actor_id' => $other->getKey(),
        'action' => 'auth.login',
        'entity_type' => 'user',
        'entity_id' => $other->getKey(),
        'unit_id' => $unit->getKey(),
    ]);

    /** @var TestCase $this */
    $this->actingAs($superAdmin);

    expect(AuditLogResource::getEloquentQuery()->pluck('id')->all())->toContain($log->getKey());
});
