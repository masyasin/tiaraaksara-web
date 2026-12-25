<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Content\Enums\SpmbClosedBehavior;
use App\Domain\Content\Models\SiteSetting;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\SpmbSettings;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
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

/**
 * Isian `globalForm` yang sah, dengan langkah SPMB berbentuk item repeater
 * (dipakai bersama `Repeater::fake()` agar kunci item numerik).
 *
 * @param  list<string>  $steps
 * @return array<string, mixed>
 */
function spmbGlobalFormData(array $steps): array
{
    return [
        'base_url' => 'https://spmb.tiaraaksara.sch.id/',
        'allowed_hosts' => 'spmb.tiaraaksara.sch.id',
        'closed_behavior' => SpmbClosedBehavior::Whatsapp->value,
        'steps' => array_map(static fn (string $step): array => ['step' => $step], $steps),
    ];
}

it('menyimpan empat kunci kontak baru lewat halaman SiteSettings', function (): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SiteSettings::class)
        ->fillForm([
            'contact_yayasan' => 'Yayasan Sekolah Islam Tiara Aksara',
            'contact_hours' => 'Senin – Jumat, 07.00 – 14.00 WIB',
            'contact_brochure' => 'https://tiaraaksara.sch.id/ppdb/',
            'contact_app_url' => 'https://play.google.com/store/apps/details?id=id.sch.tiaraaksara',
            'contact_app_ios_url' => 'https://apps.apple.com/id/app/tiara-aksara/id1234567890',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::CONTACT_APP_IOS_URL)->toBe('contact.app_ios_url')
        ->and(SiteSetting::get(SiteSetting::CONTACT_APP_IOS_URL))->toBe('https://apps.apple.com/id/app/tiara-aksara/id1234567890')
        ->and(SiteSetting::CONTACT_APP_URL)->toBe('contact.app_url')
        ->and(SiteSetting::get(SiteSetting::CONTACT_YAYASAN))->toBe('Yayasan Sekolah Islam Tiara Aksara')
        ->and(SiteSetting::get(SiteSetting::CONTACT_HOURS))->toBe('Senin – Jumat, 07.00 – 14.00 WIB')
        ->and(SiteSetting::get(SiteSetting::CONTACT_BROCHURE))->toBe('https://tiaraaksara.sch.id/ppdb/')
        ->and(SiteSetting::get(SiteSetting::CONTACT_APP_URL))->toBe('https://play.google.com/store/apps/details?id=id.sch.tiaraaksara');
});

it('memuat nilai kontak tersimpan ke form SiteSettings', function (): void {
    SiteSetting::set(SiteSetting::CONTACT_YAYASAN, 'Yayasan Uji');
    SiteSetting::set(SiteSetting::CONTACT_HOURS, 'Sabtu, 08.00 – 12.00 WIB');
    SiteSetting::set(SiteSetting::CONTACT_BROCHURE, 'https://drive.google.com/brosur');
    SiteSetting::set(SiteSetting::CONTACT_APP_URL, 'https://app.tiaraaksara.sch.id/');

    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SiteSettings::class)
        ->assertSchemaStateSet([
            'contact_yayasan' => 'Yayasan Uji',
            'contact_hours' => 'Sabtu, 08.00 – 12.00 WIB',
            'contact_brochure' => 'https://drive.google.com/brosur',
            'contact_app_url' => 'https://app.tiaraaksara.sch.id/',
        ]);
});

it('tidak mengosongkan nama yayasan saat kuncinya belum pernah diatur', function (): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SiteSettings::class)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::get(SiteSetting::CONTACT_YAYASAN))->toBe(config('app.name'));
});

it('menolak tautan brosur dan aplikasi yang bukan https', function (string $field, string $url): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SiteSettings::class)
        ->fillForm([$field => $url])
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(SiteSetting::query()->count())->toBe(0);
})->with(['contact_brochure', 'contact_app_url', 'contact_app_ios_url'])->with([
    'http' => 'http://tiaraaksara.sch.id/ppdb/',
    'javascript' => 'javascript:alert(1)',
    'tanpa skema' => 'tiaraaksara.sch.id/ppdb',
]);

it('menyimpan langkah SPMB sesuai urutan isian', function (): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(SpmbSettings::class)
        ->fillForm(spmbGlobalFormData(['Ketiga', 'Pertama', 'Kedua']), form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasNoFormErrors(form: 'globalForm');

    $undoRepeaterFake();

    expect(SiteSetting::get(SiteSetting::SPMB_STEPS))->toBe(['Ketiga', 'Pertama', 'Kedua']);
});

it('mempertahankan langkah SPMB tersimpan saat disimpan ulang tanpa diubah', function (): void {
    SiteSetting::set(SiteSetting::SPMB_STEPS, ['Satu', 'Dua']);

    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SpmbSettings::class)
        ->call('saveGlobal')
        ->assertHasNoFormErrors(form: 'globalForm');

    expect(SiteSetting::get(SiteSetting::SPMB_STEPS))->toBe(['Satu', 'Dua']);
});

it('mengisi awal empat langkah bawaan saat spmb.steps belum pernah diatur', function (): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SpmbSettings::class)
        ->call('saveGlobal')
        ->assertHasNoFormErrors(form: 'globalForm');

    expect(SiteSetting::get(SiteSetting::SPMB_STEPS))->toBe([
        'Isi formulir pendaftaran',
        'Tim SPMB menghubungi Anda',
        'Kunjungi sekolah',
        'Selesaikan administrasi',
    ]);
});

it('menerima 1 dan 6 langkah SPMB', function (int $count): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));
    $undoRepeaterFake = Repeater::fake();
    $steps = array_map(static fn (int $n): string => "Langkah {$n}", range(1, $count));

    Livewire::test(SpmbSettings::class)
        ->fillForm(spmbGlobalFormData($steps), form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasNoFormErrors(form: 'globalForm');

    $undoRepeaterFake();

    expect(SiteSetting::get(SiteSetting::SPMB_STEPS))->toBe($steps);
})->with([1, 6]);

it('menolak 0 atau 7 langkah SPMB', function (int $count): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));
    $undoRepeaterFake = Repeater::fake();
    $steps = $count === 0 ? [] : array_map(static fn (int $n): string => "Langkah {$n}", range(1, $count));

    Livewire::test(SpmbSettings::class)
        ->fillForm(spmbGlobalFormData($steps), form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasFormErrors(['steps'], form: 'globalForm');

    $undoRepeaterFake();

    expect(SiteSetting::query()->count())->toBe(0);
})->with([0, 7]);

it('menolak langkah SPMB yang kosong', function (): void {
    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminYayasan, allUnits: true));
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(SpmbSettings::class)
        ->fillForm(spmbGlobalFormData(['Isi formulir', '']), form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasFormErrors(['steps.1.step'], form: 'globalForm');

    $undoRepeaterFake();

    expect(SiteSetting::query()->count())->toBe(0);
});

it('admin unit tidak bisa mengubah spmb.steps', function (): void {
    SiteSetting::set(SiteSetting::SPMB_STEPS, ['Langkah resmi']);
    $sdit = Unit::factory()->create(['slug' => 'sdit']);

    /** @var TestCase $this */
    $this->actingAs(settingsUser(Role::AdminUnit, $sdit));
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(SpmbSettings::class)
        ->assertFormFieldIsDisabled('steps', 'globalForm')
        ->fillForm(spmbGlobalFormData(['Disusupkan']), form: 'globalForm')
        ->call('saveGlobal')
        ->assertForbidden();

    $undoRepeaterFake();

    expect(SiteSetting::get(SiteSetting::SPMB_STEPS))->toBe(['Langkah resmi']);
});

it('mencatat audit setting.updated berisi kunci yang berubah saja', function (): void {
    SiteSetting::set(SiteSetting::CONTACT_YAYASAN, 'Nama lama');
    $yayasan = settingsUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    // Simpan pertama mengisi kunci yang belum ada; catatannya dibuang dari hitungan.
    Livewire::test(SiteSettings::class)->call('save')->assertHasNoFormErrors();
    $sebelum = AuditLog::query()->where('action', 'setting.updated')->count();

    Livewire::test(SiteSettings::class)
        ->fillForm(['contact_yayasan' => 'Nama baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(SiteSettings::class)->call('save')->assertHasNoFormErrors();

    $logs = AuditLog::query()->where('action', 'setting.updated')->orderBy('id')->get();
    $log = $logs->last();

    expect($logs)->toHaveCount($sebelum + 1)
        ->and($log?->actor_id)->toBe($yayasan->getKey())
        ->and($log?->entity_type)->toBe('site_setting')
        ->and($log?->before_data)->toBe(['contact.yayasan' => 'Nama lama'])
        ->and($log?->after_data)->toBe(['contact.yayasan' => 'Nama baru']);
});

it('mencatat audit spmb.updated saat pengaturan SPMB global berubah', function (): void {
    SiteSetting::set(SiteSetting::SPMB_STEPS, ['Lama']);
    $yayasan = settingsUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(SpmbSettings::class)
        ->fillForm(spmbGlobalFormData(['Baru']), form: 'globalForm')
        ->call('saveGlobal')
        ->assertHasNoFormErrors(form: 'globalForm');

    $undoRepeaterFake();

    $log = AuditLog::query()->where('action', 'spmb.updated')->sole();

    expect($log->actor_id)->toBe($yayasan->getKey())
        ->and($log->entity_type)->toBe('site_setting')
        ->and($log->before_data['spmb.steps'] ?? null)->toBe(['Lama'])
        ->and($log->after_data['spmb.steps'] ?? null)->toBe(['Baru']);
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
