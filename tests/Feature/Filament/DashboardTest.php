<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\BackupStatus;
use App\Domain\Content\Services\SpmbClickStats;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BackupStatusWidget;
use App\Filament\Widgets\PendingRevisionsWidget;
use App\Filament\Widgets\RecentPostsWidget;
use App\Filament\Widgets\SpmbClicksChartWidget;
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

/**
 * @return array{0: Unit, 1: Unit}
 */
function dashboardTestUnits(): array
{
    return [
        Unit::factory()->create(['slug' => 'sdit']),
        Unit::factory()->create(['slug' => 'tkit']),
    ];
}

function dashboardTestUser(Role $role, ?Unit $unit = null, bool $allUnits = false): User
{
    $user = User::factory()->create(['all_units' => $allUnits, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

function dashboardRevisionFor(Unit $unit): ContentRevision
{
    $faq = Faq::factory()->forUnit($unit)->create();

    return ContentRevision::query()->create([
        'revisable_type' => 'faq',
        'revisable_id' => $faq->getKey(),
        'unit_id' => $unit->getKey(),
        'action' => RevisionAction::Update,
        'status' => RevisionStatus::Submitted,
        'snapshot' => ['attributes' => ['question' => 'Usulan?'], 'pivots' => [], 'media' => []],
        'submitted_by' => User::factory()->create()->getKey(),
    ]);
}

/**
 * Isi `spmb_clicks` untuk `$days` hari ke belakang (hari ini termasuk), satu
 * baris per hari dengan `clicks` baris — dipakai untuk menguji batas 30 hari.
 */
function seedDashboardClicks(string $slug, int $days, int $clicksPerDay = 1): void
{
    foreach (range(0, $days - 1) as $daysAgo) {
        DB::table('spmb_clicks')->insert([
            'day' => now('Asia/Jakarta')->subDays($daysAgo)->toDateString(),
            'unit_slug' => $slug,
            'source' => 'hero',
            'utm_source' => '',
            'clicks' => $clicksPerDay,
        ]);
    }
}

it('widget klik SPMB: total per unit sama dengan SUM(clicks) di DB untuk 30 hari terakhir', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    // 35 hari data: 30 hari dalam jendela + 5 hari di luar jendela yang
    // harus diabaikan agar kriteria terima benar-benar menguji filter tanggal.
    seedDashboardClicks($sdit->slug, 35);
    seedDashboardClicks($tkit->slug, 35);

    $yayasan = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    $totals = app(SpmbClickStats::class)->totalsPerUnit($yayasan);

    $since = now('Asia/Jakarta')->subDays(SpmbClickStats::WINDOW_DAYS - 1)->toDateString();
    $expected = DB::table('spmb_clicks')
        ->where('day', '>=', $since)
        ->selectRaw('unit_slug, SUM(clicks) as total')
        ->groupBy('unit_slug')
        ->pluck('total', 'unit_slug')
        ->map(static fn (mixed $total): int => (int) $total)
        ->all();

    expect($expected)->toBe(['sdit' => 30, 'tkit' => 30])
        ->and($totals)->toBe($expected);
});

it('widget klik SPMB membatasi scope: admin_unit SDIT tidak melihat klik unit lain', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    seedDashboardClicks($sdit->slug, 5);
    seedDashboardClicks($tkit->slug, 5);
    seedDashboardClicks('semua', 5);

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    $totals = app(SpmbClickStats::class)->totalsPerUnit($adminSdit);

    expect($totals)->toHaveKey('sdit')
        ->and($totals)->not->toHaveKey('tkit')
        ->and($totals)->not->toHaveKey('semua');
});

it('widget klik SPMB: admin_yayasan (all_units) ikut melihat klik portal "semua"', function (): void {
    [$sdit] = dashboardTestUnits();

    seedDashboardClicks($sdit->slug, 3);
    seedDashboardClicks('semua', 3);

    $yayasan = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    $totals = app(SpmbClickStats::class)->totalsPerUnit($yayasan);

    expect($totals)->toHaveKey('sdit')->and($totals)->toHaveKey('semua');
});

it('widget revisi menunggu menghitung sesuai scope unit aktor', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    dashboardRevisionFor($sdit);
    dashboardRevisionFor($sdit);
    dashboardRevisionFor($tkit);

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(PendingRevisionsWidget::class)
        ->assertOk()
        ->assertSee('Revisi menunggu')
        ->assertSee('2');
});

it('widget berita terbaru hanya menampilkan berita dalam scope unit admin', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    $sditPost = Post::factory()->forUnits($sdit)->published()->create();
    $tkitPost = Post::factory()->forUnits($tkit)->published()->create();

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(RecentPostsWidget::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$sditPost])
        ->assertCanNotSeeTableRecords([$tkitPost]);
});

it('status backup tidak gagal walau belum ada backup tersimpan', function (): void {
    $yayasan = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    $report = app(BackupStatus::class)->latest();

    expect($report->hasBackup())->toBeFalse();

    Livewire::test(BackupStatusWidget::class)->assertOk();
});

it('halaman dashboard memuat seluruh widget tanpa galat untuk super_admin', function (): void {
    [$sdit] = dashboardTestUnits();
    seedDashboardClicks($sdit->slug, 2);
    dashboardRevisionFor($sdit);
    Post::factory()->forUnits($sdit)->published()->create();

    $super = dashboardTestUser(Role::SuperAdmin, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($super);

    Livewire::test(Dashboard::class)->assertOk();
    Livewire::test(SpmbClicksChartWidget::class)->assertOk();
});
