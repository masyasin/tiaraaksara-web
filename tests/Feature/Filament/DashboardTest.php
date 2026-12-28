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
use App\Filament\Widgets\DashboardStatsWidget;
use App\Filament\Widgets\RecentPostsWidget;
use App\Filament\Widgets\SpmbClicksChartWidget;
use App\Filament\Widgets\SpmbClicksTrendWidget;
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
        Unit::factory()->create(['slug' => 'sdit', 'short_name' => 'SDIT']),
        Unit::factory()->create(['slug' => 'tkit', 'short_name' => 'TKIT']),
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

it('tren klik harian: total per hari sama dengan SUM(clicks) di DB, bolong diisi 0', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    // Hanya 5 hari terakhir yang punya data: sisanya di jendela 30 hari
    // harus tetap muncul sebagai 0, bukan hilang dari seri.
    seedDashboardClicks($sdit->slug, 5, clicksPerDay: 3);
    seedDashboardClicks($tkit->slug, 5, clicksPerDay: 2);

    $yayasan = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    $daily = app(SpmbClickStats::class)->dailyTotals($yayasan);

    $since = now('Asia/Jakarta')->subDays(SpmbClickStats::WINDOW_DAYS - 1)->toDateString();
    $expected = DB::table('spmb_clicks')
        ->where('day', '>=', $since)
        ->selectRaw('day, SUM(clicks) as total')
        ->groupBy('day')
        ->pluck('total', 'day')
        ->map(static fn (mixed $total): int => (int) $total)
        ->all();

    $today = now('Asia/Jakarta')->toDateString();

    expect($daily)->toHaveCount(SpmbClickStats::WINDOW_DAYS)
        ->and(array_sum($daily))->toBe(25) // 5 hari x (3 + 2)
        ->and($daily[$today])->toBe($expected[$today] ?? 0)
        ->and(array_filter($daily, fn (int $v): bool => $v === 0))->toHaveCount(SpmbClickStats::WINDOW_DAYS - 5);
});

it('tren klik harian membatasi scope: admin_unit SDIT tidak ikut menghitung klik unit lain', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    seedDashboardClicks($sdit->slug, 3, clicksPerDay: 4);
    seedDashboardClicks($tkit->slug, 3, clicksPerDay: 100);

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    $daily = app(SpmbClickStats::class)->dailyTotals($adminSdit);

    expect(array_sum($daily))->toBe(12); // 3 hari x 4, TKIT tidak ikut
});

it('widget tren klik harian merender tanpa galat', function (): void {
    [$sdit] = dashboardTestUnits();
    seedDashboardClicks($sdit->slug, 10);

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(SpmbClicksTrendWidget::class)->assertOk();
});

it('widget statistik: revisi menunggu menghitung sesuai scope unit aktor', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    dashboardRevisionFor($sdit);
    dashboardRevisionFor($sdit);
    dashboardRevisionFor($tkit);

    $adminSdit = dashboardTestUser(Role::AdminUnit, $sdit);

    /** @var TestCase $this */
    $this->actingAs($adminSdit);

    Livewire::test(DashboardStatsWidget::class)
        ->assertOk()
        ->assertSee('Revisi menunggu')
        ->assertSee('2');
});

it('dasbor menyapa pengelola dengan namanya', function (): void {
    $admin = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($admin);

    Livewire::test(Dashboard::class)->assertSee('Assalamu\'alaikum, '.$admin->name);
});

it('widget statistik: kartu diberi warna sesuai keadaannya dan keterangan tanpa istilah teknis', function (): void {
    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(DashboardStatsWidget::class)
        ->assertSeeHtml('tiara-stat--success')
        ->assertSeeHtml('tiara-stat--info')
        ->assertSeeHtml('tiara-stat--warning')
        ->assertSee('Di unit yang Anda kelola')
        ->assertDontSee('scope');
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

it('widget statistik: status backup tidak gagal walau belum ada backup tersimpan', function (): void {
    $yayasan = dashboardTestUser(Role::AdminYayasan, allUnits: true);

    /** @var TestCase $this */
    $this->actingAs($yayasan);

    $report = app(BackupStatus::class)->latest();

    expect($report->hasBackup())->toBeFalse();

    Livewire::test(DashboardStatsWidget::class)
        ->assertOk()
        ->assertSee('Backup terakhir')
        ->assertSee('Belum ada backup');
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
    Livewire::test(SpmbClicksTrendWidget::class)->assertOk();
});

it('rincian per jenjang memuat semua jenjang termasuk yang belum diklik, urut seperti situs', function (): void {
    $tkit = Unit::factory()->create(['slug' => 'tkit', 'short_name' => 'TKIT', 'sort_order' => 2]);
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'short_name' => 'SDIT', 'sort_order' => 3]);
    Unit::factory()->create(['slug' => 'tkq', 'short_name' => 'TKQ', 'sort_order' => 1]);

    seedDashboardClicks($sdit->slug, 3);
    seedDashboardClicks($tkit->slug, 1);

    $rows = app(SpmbClickStats::class)->breakdownPerUnit(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    expect($rows)->toBe([
        ['slug' => 'tkq', 'label' => 'TKQ', 'total' => 0],
        ['slug' => 'tkit', 'label' => 'TKIT', 'total' => 1],
        ['slug' => 'sdit', 'label' => 'SDIT', 'total' => 3],
        ['slug' => 'semua', 'label' => 'Portal', 'total' => 0],
    ]);
});

it('rincian per jenjang membatasi scope: admin_unit hanya melihat jenjangnya, tanpa baris Portal', function (): void {
    [$sdit, $tkit] = dashboardTestUnits();

    seedDashboardClicks($tkit->slug, 2);

    $rows = app(SpmbClickStats::class)->breakdownPerUnit(dashboardTestUser(Role::AdminUnit, $sdit));

    expect($rows)->toBe([['slug' => 'sdit', 'label' => 'SDIT', 'total' => 0]]);
});

it('widget per jenjang menampilkan nama dan angka tiap jenjang langsung sebagai teks', function (): void {
    [$sdit] = dashboardTestUnits();
    seedDashboardClicks($sdit->slug, 4);

    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SpmbClicksChartWidget::class)
        ->assertSeeInOrder(['SDIT', '4'])
        ->assertSee('TKIT')
        ->assertSee('Portal')
        ->assertSeeHtml('--tiara-bar: 1')
        ->assertSeeHtml('--tiara-bar: 0');
});

it('grafik tren menyebut total dan puncak, dan menyediakan tabel hari yang ada kliknya', function (): void {
    [$sdit] = dashboardTestUnits();
    seedDashboardClicks($sdit->slug, 2, clicksPerDay: 3);

    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    $today = now('Asia/Jakarta')->translatedFormat('d M');

    Livewire::test(SpmbClicksTrendWidget::class)
        ->assertSee('6 klik, terbanyak 3 pada ')
        ->assertSeeHtml('<th scope="row">'.$today.'</th>');
});

it('grafik tren tanpa klik mengatakan belum ada klik', function (): void {
    dashboardTestUnits();

    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(SpmbClicksTrendWidget::class)->assertSee('Belum ada klik dalam 30 hari terakhir');
});

it('grafik tren: sumbu bilangan bulat dan lengkung garis tidak turun di bawah nol', function (): void {
    dashboardTestUnits();

    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    $widget = new SpmbClicksTrendWidget;
    $options = (fn (): array => $this->getOptions())->call($widget);
    $dataset = (fn (): array => $this->getData())->call($widget)['datasets'][0];

    expect($options['scales']['y']['beginAtZero'])->toBeTrue()
        ->and($options['scales']['y']['ticks']['precision'])->toBe(0)
        ->and($dataset['cubicInterpolationMode'])->toBe('monotone')
        // Warna diatur theme.css agar mengikuti tema terang dan gelap.
        ->and($dataset)->not->toHaveKeys(['borderColor', 'backgroundColor']);
});

it('kartu klik memuat garis mini tren hanya bila ada klik', function (): void {
    [$sdit] = dashboardTestUnits();

    /** @var TestCase $this */
    $this->actingAs(dashboardTestUser(Role::AdminYayasan, allUnits: true));

    Livewire::test(DashboardStatsWidget::class)->assertDontSeeHtml('fi-wi-stats-overview-stat-chart');

    seedDashboardClicks($sdit->slug, 2);

    Livewire::test(DashboardStatsWidget::class)->assertSeeHtml('fi-wi-stats-overview-stat-chart');
});
