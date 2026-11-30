<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Exit gate Fase 1 (T-023), kriteria 10 §3 ("T-023 (Admin CMS)"):
 *
 * - `SchemaParityTest`, `ScopeTest`, `RevisionFlowTest`, `DelegationTest`,
 *   `NavigationTest` hijau — berkas terpisah, bukan di sini; `PanelCoverageTest`,
 *   `MatrixTest`, `MfaRequiredTest` (06 §8) juga wajib hijau.
 * - BR-003 (persetujuan/revisi): `tests/Feature/Content/RevisionFlowTest.php`.
 * - BR-004 (consent testimoni): `tests/Feature/Filament/FaqFacilityTestimonialTest.php`.
 * - BR-005 (alt wajib): `tests/Feature/Content/UploadTest.php`.
 * - BR-006 (optimistic lock): `tests/Feature/Content/RevisionFlowTest.php`.
 * - BR-011 (slug berita + redirect): `tests/Feature/Content/PostSlugTest.php`.
 * - BR-012 (validasi & konversi foto): `tests/Feature/Content/UploadTest.php`.
 * - BR-014 (scope konten multi-unit): `tests/Feature/Filament/FaqFacilityTestimonialTest.php`,
 *   `App\Domain\Access\Support\MultiUnitScopeGuard`.
 *
 * Yang diuji KHUSUS di sini — belum ditutup berkas manapun di atas: akses
 * HTTP sungguhan (bukan sekadar `$user->can()`/`canAccess()` PHP-level) ke
 * SETIAP Resource/Page panel untuk SETIAP role, sesuai 06 §4 + §5. Ini
 * "seluruh Resource dapat dipakai per role" pada kriteria terima TASKS.md
 * secara harfiah — MatrixTest hanya menguji permission, NavigationTest
 * hanya menguji `canAccess()`/grup menu, bukan response HTTP nyata.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function phase1GateUser(Role $role, ?Unit $unit = null): User
{
    $user = User::factory()->create([
        'must_change_password' => false,
        'all_units' => $role->isYayasanWide(),
    ]);
    $user->assignRole($role->value);
    $user->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

    if ($unit instanceof Unit) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user->fresh();
}

/**
 * Status HTTP yang diharapkan per route × role, 06 §4 + §5. Kunci baris =
 * nama rute Filament; `true` = 200 (bisa dipakai), `false` = 403 (ditolak).
 *
 * @return array<string, array<string, bool>>
 */
function phase1AccessMatrix(): array
{
    $sa = Role::SuperAdmin->value;
    $ay = Role::AdminYayasan->value;
    $au = Role::AdminUnit->value;
    $ek = Role::EditorKonten->value;

    return [
        // content.view (06 §4): semua role.
        'filament.admin.resources.units.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        'filament.admin.resources.faqs.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        'filament.admin.resources.facilities.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        'filament.admin.resources.testimonials.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        'filament.admin.resources.posts.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        'filament.admin.resources.revisions.index' => [$sa => true, $ay => true, $au => true, $ek => true],
        // ContentBlockPolicy::viewAny — content.view DAN all_units (T-016).
        'filament.admin.resources.portal-blocks.index' => [$sa => true, $ay => true, $au => false, $ek => false],
        // SiteSettings::canAccess — setting.view DAN all_units (T-020).
        'filament.admin.pages.site-settings' => [$sa => true, $ay => true, $au => false, $ek => false],
        // SpmbSettings::canAccess — setting.view ATAU content.view (T-020):
        // semua role tetap bisa buka halamannya (bagian per-unit saja untuk
        // yang tanpa setting.update/all_units).
        'filament.admin.pages.spmb-settings' => [$sa => true, $ay => true, $au => true, $ek => true],
        // redirect.manage: hanya yayasan-wide.
        'filament.admin.resources.redirects.index' => [$sa => true, $ay => true, $au => false, $ek => false],
        // user.view: admin_unit tetap dapat (scoped ke editor_konten unitnya).
        'filament.admin.resources.users.index' => [$sa => true, $ay => true, $au => true, $ek => false],
        // role.view: hanya yayasan-wide.
        'filament.admin.pages.role-matrix' => [$sa => true, $ay => true, $au => false, $ek => false],
        // audit.view: admin_unit tetap dapat (scoped ke unitnya).
        'filament.admin.resources.audit-logs.index' => [$sa => true, $ay => true, $au => true, $ek => false],
    ];
}

it('seluruh Resource/Page panel dapat dipakai sesuai role 06 §4–§5', function (): void {
    [$sdit, $tkit] = [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];

    $users = [
        Role::SuperAdmin->value => phase1GateUser(Role::SuperAdmin),
        Role::AdminYayasan->value => phase1GateUser(Role::AdminYayasan),
        Role::AdminUnit->value => phase1GateUser(Role::AdminUnit, $sdit),
        Role::EditorKonten->value => phase1GateUser(Role::EditorKonten, $tkit),
    ];

    $failures = [];

    foreach (phase1AccessMatrix() as $routeName => $expectations) {
        foreach ($expectations as $roleValue => $shouldBeAllowed) {
            /** @var TestCase $this */
            $response = $this->actingAs($users[$roleValue])->get(route($routeName));

            $actualAllowed = $response->getStatusCode() === 200;

            if ($actualAllowed !== $shouldBeAllowed) {
                $failures[] = sprintf(
                    '%s × %s: diharapkan %s, nyatanya %d',
                    $routeName,
                    $roleValue,
                    $shouldBeAllowed ? '200' : '403',
                    $response->getStatusCode(),
                );
            }
        }
    }

    expect($failures)->toBe([]);
});

it('menolak tamu (belum login) ke seluruh Resource/Page panel', function (): void {
    foreach (array_keys(phase1AccessMatrix()) as $routeName) {
        /** @var TestCase $this */
        $this->get(route($routeName))->assertRedirect(Filament::getLoginUrl());
    }
});
