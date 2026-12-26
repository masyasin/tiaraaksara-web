<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Services\WordpressMap;
use App\Domain\Content\Services\WordpressPersonalData;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LegacyContentSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->seed(UnitSeeder::class);

    // Pengaju revisi kolom unit.
    User::factory()->create(['all_units' => true, 'status' => 'active'])
        ->assignRole(Role::SuperAdmin->value);
});

/**
 * @return list<int>
 */
function legacyCounts(): array
{
    return [
        Staff::query()->count(),
        Achievement::query()->count(),
        Event::query()->count(),
        Download::query()->count(),
        Testimonial::query()->count(),
        Page::query()->count(),
        ContentRevision::query()->count(),
    ];
}

it('menanam konten lama sebagai draf', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    foreach ([Staff::class, Achievement::class, Event::class, Download::class, Testimonial::class, Page::class] as $model) {
        expect($model::query()->count())->toBeGreaterThan(0)
            ->and($model::query()->where('status', '!=', PublishStatus::Draft->value)->count())->toBe(0);
    }

    expect(Testimonial::query()->count())->toBe(10)
        ->and(Testimonial::query()->where('consent_on_file', true)->count())->toBe(0)
        ->and(Event::query()->count())->toBe(9)
        ->and(Download::query()->count())->toBe(5)
        ->and(Page::query()->orderBy('slug')->pluck('slug')->all())->toBe(['kurikulum', 'panduan-pendaftaran', 'profil'])
        // Judul ini juga menjadi tautan footer; alamat halamannya tetap.
        ->and(Page::query()->where('slug', 'panduan-pendaftaran')->sole()->title)->toBe('Panduan SPMB')
        ->and(Page::query()->where('slug', 'profil')->sole()->is_system)->toBeTruthy()
        ->and(Page::query()->where('slug', 'profil')->sole()->body_html)->toContain('<h2>Visi</h2>');
});

it('menggabungkan guru lintas unit dan menandai kepala jenjang', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $head = Staff::query()->where('name', 'like', 'Lisnawati%')->sole();

    expect($head->is_leader)->toBeTrue()
        ->and($head->units()->orderBy('units.slug')->pluck('slug')->all())->toBe(['tkit', 'tkq']);
});

it('tidak memuat nama anak atau data pribadi', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $text = (string) json_encode([
        Testimonial::query()->get(['person_name', 'person_role', 'summary']),
        Staff::query()->get(['name', 'position']),
        Page::query()->get(['title', 'lead', 'body_html']),
        Achievement::query()->get(['title', 'description']),
        Event::query()->get(['title', 'description']),
        ContentRevision::query()->get(['snapshot']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $children = ['Maura', 'Khabib', 'Khairana', 'Dimas Arya', 'Naufal', 'Bilal', 'Alya Shafa', 'Deva Laena', 'Rayyanka'];

    foreach ($children as $child) {
        expect($text)->not->toContain($child);
    }

    expect(WordpressPersonalData::contains($text))->toBeFalse();
});

it('mengajukan kolom unit sebagai revisi tanpa mengubah unit terbit', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $unit = Unit::query()->where('slug', 'sdit')->sole();

    expect($unit->vision)->toBeNull()
        ->and(ContentRevision::query()->submitted()->where('revisable_type', 'unit')->count())->toBe(5);

    $reviewer = User::factory()->create(['all_units' => true, 'status' => 'active']);
    $reviewer->assignRole(Role::SuperAdmin->value);

    app(ApproveRevision::class)->handle(
        ContentRevision::query()->forEntity('unit', $unit->id)->sole(),
        $reviewer,
    );

    $unit->refresh();

    expect($unit->vision)->toContain('Lembaga Pendidikan')
        ->and($unit->missions)->toHaveCount(6)
        ->and($unit->graduate_profile)->toHaveCount(4)
        ->and($unit->subjects)->toContain('Bahasa Arab')
        ->and($unit->extracurriculars)->toContain(['name' => 'Pramuka', 'type' => 'wajib'])
        ->and(Unit::query()->where('slug', 'smkit')->sole()->revisions()->sole()->snapshot['attributes'])
        ->not->toHaveKey('subjects');
});

it('tidak menimpa data yang sudah ada dan aman diulang', function (): void {
    Staff::query()->create([
        'name' => 'Sukma Sanjaya, S.Kom',
        'position' => 'Jabatan suntingan admin',
        'status' => PublishStatus::Published,
    ]);
    Unit::query()->where('slug', 'tkq')->sole()->update(['vision' => 'Visi dari admin']);

    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);
    $before = legacyCounts();
    $this->seed(LegacyContentSeeder::class);

    expect(legacyCounts())->toBe($before)
        ->and(Staff::query()->where('name', 'like', 'Sukma%')->sole()->position)->toBe('Jabatan suntingan admin')
        ->and(Unit::query()->where('slug', 'tkq')->sole()->revisions()->sole()->snapshot['attributes'])
        ->not->toHaveKey('vision');
});

it('tidak menghidupkan atau menggandakan item yang sudah diubah atau dihapus admin', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    Achievement::query()->orderBy('id')->firstOrFail()->update(['title' => 'Judul diperbaiki sekolah']);
    Testimonial::query()->orderBy('id')->firstOrFail()->update(['summary' => 'Ringkasan diperbaiki sekolah']);
    Event::query()->orderBy('id')->firstOrFail()->delete();
    Staff::query()->where('name', 'like', 'Zaenal%')->sole()->delete();
    $before = legacyCounts();

    $this->seed(LegacyContentSeeder::class);

    expect(legacyCounts())->toBe($before);
});

it('menanam brosur SDIT dan panduan pendaftaran yang bisa dihapus admin', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $sdit = Unit::query()->where('slug', 'sdit')->sole();
    $brochure = Download::query()->where('unit_id', $sdit->id)->sole();
    $guide = Page::query()->where('slug', 'panduan-pendaftaran')->sole();

    expect($brochure->url)->toContain('1-GoJ9-yxEi1bk-geuucQ7H_6n919FahG')
        ->and($guide->is_system)->toBeFalsy()
        ->and($guide->body_html)->toContain('Tiara Aksara Mobile')->toContain('<ol>');
});

it('mengajukan uraian fasilitas sebagai revisi tanpa mengubah yang terbit', function (): void {
    $empty = Facility::query()->create(['name' => 'Mushola', 'status' => PublishStatus::Published]);
    $written = Facility::query()->create(['name' => 'Perpustakaan', 'description' => 'Uraian dari admin', 'status' => PublishStatus::Published]);

    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $revision = ContentRevision::query()->submitted()->where('revisable_type', 'facility')->sole();

    expect($revision->revisable_id)->toBe($empty->id)
        ->and($revision->snapshot['attributes']['description'])->toStartWith('Mushola yang bersih')
        ->and($empty->refresh()->description)->toBeNull()
        ->and($written->refresh()->description)->toBe('Uraian dari admin');
});

it('menggabungkan uraian ke revisi foto yang masih menunggu', function (): void {
    $facility = Facility::query()->create(['name' => 'Mushola', 'status' => PublishStatus::Published]);
    $submitter = User::query()->sole();
    $photos = app(SubmitRevision::class)->handle($facility, $submitter, RevisionAction::Update, WordpressMap::NOTE, [
        'attributes' => [],
        'pivots' => [],
        'media' => ['photo' => [], 'gallery' => [901, 902]],
    ]);

    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    $revision = ContentRevision::query()->submitted()->where('revisable_type', 'facility')->sole();

    expect($revision->id)->toBe($photos->id)
        ->and($revision->snapshot['media']['gallery'])->toBe([901, 902])
        ->and($revision->snapshot['attributes']['description'])->toStartWith('Mushola yang bersih');
});

it('mengisi alamat aplikasi pendaftaran bila masih kosong', function (): void {
    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    expect(SiteSetting::get(SiteSetting::CONTACT_APP_URL))->toBe('https://play.google.com/store/apps/details?id=com.ziad.tiaraaksara');
});

it('tidak menimpa alamat aplikasi yang diisi admin', function (): void {
    SiteSetting::set(SiteSetting::CONTACT_APP_URL, 'https://app.tiaraaksara.sch.id/');

    /** @var TestCase $this */
    $this->seed(LegacyContentSeeder::class);

    expect(SiteSetting::get(SiteSetting::CONTACT_APP_URL))->toBe('https://app.tiaraaksara.sch.id/');
});

it('tidak berjalan lewat jalur tanpa event model', function (): void {
    expect(class_uses_recursive(LegacyContentSeeder::class))->not->toContain(WithoutModelEvents::class);

    $source = (string) file_get_contents((string) (new ReflectionClass(DatabaseSeeder::class))->getFileName());

    expect($source)->not->toContain('Legacy');
});
