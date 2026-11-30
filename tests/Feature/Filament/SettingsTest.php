<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\SpmbClosedBehavior;
use App\Domain\Content\Models\SiteSetting;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\SpmbSettings;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function settingsUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

it('menyimpan pengaturan global lewat halaman SiteSettings', function (): void {
    $yayasan = settingsUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(SiteSettings::class)
        ->fillForm([
            'contact_phone' => '0212345678',
            'contact_email' => 'info@tiaraaksara.sch.id',
            'ambulance_enabled' => true,
            'four_eyes' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::get(SiteSetting::CONTACT_PHONE))->toBe('0212345678')
        ->and(SiteSetting::get(SiteSetting::CONTACT_EMAIL))->toBe('info@tiaraaksara.sch.id')
        ->and(SiteSetting::get(SiteSetting::AMBULANCE_ENABLED))->toBeTrue()
        ->and(SiteSetting::fourEyesEnabled())->toBeTrue();
});

it('admin unit tanpa all_units tidak dapat mengakses SiteSettings', function (): void {
    [$sdit] = [Unit::factory()->create(['slug' => 'sdit'])];
    $adminUnit = settingsUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminUnit);

    expect(SiteSettings::canAccess())->toBeFalse();
});

it('admin unit mengubah status SPMB unitnya sendiri lewat halaman SpmbSettings', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'spmb_status' => 'closed']);
    $adminSdit = settingsUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(SpmbSettings::class)
        ->fillForm(["units.{$sdit->getKey()}.spmb_status" => 'open'], form: 'unitsForm')
        ->call('saveUnits')
        ->assertHasNoFormErrors();

    expect($sdit->refresh()->spmb_status)->toBe('open');
});

it('admin unit tidak dapat mengubah pengaturan global SPMB', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $adminSdit = settingsUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(SpmbSettings::class)
        ->fillForm(['base_url' => 'https://spmb-lain.example.com/'], form: 'globalForm')
        ->call('saveGlobal')
        ->assertForbidden();

    expect(SiteSetting::get(SiteSetting::SPMB_BASE_URL))->toBeNull();
});

it('admin unit tidak melihat unit lain pada tabel SpmbSettings', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    $adminSdit = settingsUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    $component = Livewire::test(SpmbSettings::class);
    $visibleIds = array_keys($component->get('unitsData'));

    expect($visibleIds)->toContain($sdit->getKey())
        ->and($visibleIds)->not->toContain($tkit->getKey());
});

it('menolak URL SPMB global dengan host di luar allowlist', function (): void {
    $yayasan = settingsUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(SpmbSettings::class)
        ->fillForm([
            'base_url' => 'https://evil.example.com/daftar',
            'allowed_hosts' => 'spmb.tiaraaksara.sch.id',
            'closed_behavior' => SpmbClosedBehavior::Whatsapp->value,
        ], form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasFormErrors(['base_url'], form: 'globalForm');

    expect(SiteSetting::get(SiteSetting::SPMB_BASE_URL))->toBeNull();
});

it('yayasan menyimpan pengaturan global SPMB dengan host dalam allowlist', function (): void {
    $yayasan = settingsUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    Livewire::test(SpmbSettings::class)
        ->fillForm([
            'base_url' => 'https://spmb.tiaraaksara.sch.id/',
            'allowed_hosts' => 'spmb.tiaraaksara.sch.id, ppdb.tiaraaksara.sch.id',
            'closed_behavior' => SpmbClosedBehavior::Whatsapp->value,
        ], form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasNoFormErrors();

    expect(SiteSetting::get(SiteSetting::SPMB_BASE_URL))->toBe('https://spmb.tiaraaksara.sch.id/')
        ->and(SiteSetting::get(SiteSetting::SPMB_ALLOWED_HOSTS))->toBe(['spmb.tiaraaksara.sch.id', 'ppdb.tiaraaksara.sch.id']);
});
