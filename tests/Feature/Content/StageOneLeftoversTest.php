<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Redirect;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Services\PageCache;
use App\Filament\Pages\SpmbSettings;
use App\Filament\Resources\Facilities\Pages\EditFacility;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();
});

function leftoverUser(Role $role, ?Unit $unit = null): User
{
    $user = User::factory()->create(['all_units' => $unit === null, 'must_change_password' => false]);
    $user->assignRole($role->value);

    if ($unit !== null) {
        $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);
    }

    return $user;
}

// Simpan langsung dan `lock_version` (BR-006).

it('menaikkan lock_version saat penerbit menyimpan langsung', function (): void {
    /** @var TestCase $this */
    $faq = Faq::factory()->published()->create(['lock_version' => 1]);
    $this->actingAs(leftoverUser(Role::AdminYayasan));

    Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
        ->fillForm(['question' => 'Pertanyaan baru pertama?'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['question' => 'Pertanyaan baru kedua?'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($faq->refresh()->lock_version)->toBe(3)
        ->and($faq->question)->toBe('Pertanyaan baru kedua?');
});

it('menganggap revisi lama konflik setelah penerbit menyimpan langsung', function (): void {
    /** @var TestCase $this */
    $faq = Faq::factory()->published()->create(['lock_version' => 1]);
    $editor = leftoverUser(Role::EditorKonten);
    $admin = leftoverUser(Role::AdminYayasan);

    $faq->question = 'Usulan editor?';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    $this->actingAs($admin);
    Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
        ->fillForm(['question' => 'Perbaikan admin?'])
        ->call('save');

    expect(fn () => app(ApproveRevision::class)->handle($revision, $admin))->toThrow(RevisionException::class)
        ->and($faq->fresh()?->question)->toBe('Perbaikan admin?');
});

it('menolak form usang tanpa mengubah data (BR-006)', function (Role $role): void {
    /** @var TestCase $this */
    $faq = Faq::factory()->published()->create(['lock_version' => 1, 'question' => 'Awal?']);
    $this->actingAs(leftoverUser($role));

    $page = Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()]);

    // Orang lain menyimpan setelah form ini dibuka.
    Faq::query()->whereKey($faq->getKey())->update(['question' => 'Diubah orang lain?', 'lock_version' => 2]);

    $page->fillForm(['question' => 'Isi dari form usang?'])
        ->call('save')
        ->assertNotified('Perubahan tidak disimpan');

    expect($faq->refresh()->question)->toBe('Diubah orang lain?')
        ->and($faq->lock_version)->toBe(2)
        ->and(ContentRevision::query()->count())->toBe(0);
})->with([
    'penerbit' => [Role::AdminYayasan],
    'pengaju' => [Role::EditorKonten],
]);

it('menaikkan lock_version saat penerbit menyimpan halaman unit', function (): void {
    /** @var TestCase $this */
    $unit = Unit::factory()->create(['slug' => 'sdit', 'lock_version' => 1]);
    $this->actingAs(leftoverUser(Role::AdminYayasan));

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['tagline' => 'Slogan baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->refresh()->lock_version)->toBe(2)
        ->and($unit->tagline)->toBe('Slogan baru');
});

// Perubahan unit saja (BR-010).

it('menaikkan content_version bila hanya pilihan unit yang berubah', function (): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $tkit = Unit::factory()->create(['slug' => 'tkit']);
    $facility = Facility::query()->create(['name' => 'Perpustakaan', 'status' => 'published', 'lock_version' => 1]);
    $facility->units()->attach($sdit->getKey());

    $this->actingAs(leftoverUser(Role::AdminYayasan));
    $page = Livewire::test(EditFacility::class, ['record' => $facility->getRouteKey()]);
    $before = app(PageCache::class)->version();

    $page->fillForm(['units' => [$sdit->getKey(), $tkit->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($facility->units()->count())->toBe(2)
        ->and(app(PageCache::class)->version())->toBeGreaterThan($before);
});

// Rantai redirect (BR-008).

it('menolak redirect yang asalnya sudah menjadi tujuan redirect lain', function (string $existingTarget): void {
    $domain = (string) config('tiara.domain');
    Redirect::query()->create(['from_host' => $domain, 'from_path' => '/a/', 'to_url' => str_replace('{domain}', $domain, $existingTarget), 'status_code' => 301]);

    expect(fn () => Redirect::query()->create(['from_host' => $domain, 'from_path' => '/b/', 'to_url' => '/c', 'status_code' => 301]))
        ->toThrow(ValidationException::class)
        ->and(Redirect::query()->count())->toBe(1);
})->with([
    'path' => ['/b'],
    'path dengan garis miring' => ['/B/'],
    'url penuh' => ['https://{domain}/b?utm=1'],
]);

it('menolak redirect yang menunjuk dirinya sendiri', function (): void {
    $domain = (string) config('tiara.domain');

    expect(fn () => Redirect::query()->create(['from_host' => $domain, 'from_path' => '/a/', 'to_url' => '/A', 'status_code' => 301]))
        ->toThrow(ValidationException::class);
});

it('tetap mengizinkan menyunting redirect yang sah dan dua redirect ke tujuan yang sama', function (): void {
    $domain = (string) config('tiara.domain');
    $first = Redirect::query()->create(['from_host' => $domain, 'from_path' => '/a/', 'to_url' => '/tujuan', 'status_code' => 301]);
    Redirect::query()->create(['from_host' => $domain, 'from_path' => '/b/', 'to_url' => '/tujuan', 'status_code' => 301]);

    $first->update(['status_code' => 302]);

    expect(Redirect::query()->count())->toBe(2)
        ->and($first->refresh()->status_code)->toBe(302);
});

it('meratakan redirect manual bergaris miring saat slug berita diganti', function (): void {
    $domain = (string) config('tiara.domain');
    $post = Post::factory()->published()->create(['title' => 'Satu']);
    Redirect::query()->create(['from_host' => $domain, 'from_path' => '/lama/', 'to_url' => '/berita/satu/', 'status_code' => 301]);

    $post->update(['slug' => 'dua']);

    expect(Redirect::query()->where('from_path', '/lama/')->value('to_url'))->toBe('/berita/dua')
        ->and(Redirect::query()->where('from_path', '/berita/satu/')->value('to_url'))->toBe('/berita/dua');
});

// Audit status SPMB per unit (09 §6).

it('mencatat audit saat status SPMB satu unit berubah', function (): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'spmb_status' => 'closed', 'lock_version' => 1]);
    $tkit = Unit::factory()->create(['slug' => 'tkit', 'spmb_status' => 'closed']);
    $admin = leftoverUser(Role::AdminYayasan);
    $this->actingAs($admin);

    Livewire::test(SpmbSettings::class)
        // `fillForm` mengganti seluruh isi repeater `units`, jadi kedua unit diisi.
        ->fillForm(["units.{$sdit->getKey()}.spmb_status" => 'open', "units.{$tkit->getKey()}.spmb_status" => 'closed'], 'unitsForm')
        ->call('saveUnits')
        ->assertHasNoFormErrors();

    $log = AuditLog::query()->where('action', 'spmb.updated')->sole();

    expect($log->actor_id)->toBe($admin->getKey())
        ->and($log->entity_type)->toBe('unit')
        ->and($log->entity_id)->toBe($sdit->getKey())
        ->and($log->unit_id)->toBe($sdit->getKey())
        ->and($log->before_data['spmb_status'] ?? null)->toBe('closed')
        ->and($log->after_data['spmb_status'] ?? null)->toBe('open')
        ->and($sdit->refresh()->lock_version)->toBe(2)
        ->and($tkit->refresh()->lock_version)->toBe(1);
});

it('mencatat audit status SPMB yang berubah lewat halaman unit', function (): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'spmb_status' => 'closed']);
    $this->actingAs(leftoverUser(Role::AdminYayasan));

    Livewire::test(EditUnit::class, ['record' => $sdit->getRouteKey()])
        ->fillForm(['spmb_status' => 'open'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(AuditLog::query()->where('action', 'spmb.updated')->where('unit_id', $sdit->getKey())->count())->toBe(1);
});

it('mencatat audit status SPMB yang berubah lewat persetujuan revisi', function (): void {
    /** @var TestCase $this */
    $sdit = Unit::factory()->create(['slug' => 'sdit', 'spmb_status' => 'closed']);
    $sdit->spmb_status = 'open';
    $revision = app(SubmitRevision::class)->handle($sdit, leftoverUser(Role::EditorKonten));
    $admin = leftoverUser(Role::AdminYayasan);
    $this->actingAs($admin);

    app(ApproveRevision::class)->handle($revision, $admin);

    $log = AuditLog::query()->where('action', 'spmb.updated')->sole();

    expect($log->unit_id)->toBe($sdit->getKey())
        ->and($log->after_data['spmb_status'] ?? null)->toBe('open');
});

// Berita terbit berwaktu masa depan (BR-009, BR-010).

it('menjadwalkan berita terbit berwaktu masa depan agar cache naik saat waktunya', function (): void {
    /** @var TestCase $this */
    $post = Post::factory()->published(now()->addHour())->create();

    expect($post->refresh()->status)->toBe(PostStatus::Scheduled);

    $before = app(PageCache::class)->version();
    $this->travel(2)->hours();
    $this->artisan('tiara:publish-scheduled')->assertSuccessful();

    expect($post->refresh()->status)->toBe(PostStatus::Published)
        ->and(app(PageCache::class)->version())->toBeGreaterThan($before);
});

// Hapus langsung butuh hak terbit (06 §4 catatan 1).

it('tidak mengizinkan editor menghapus langsung konten lama', function (): void {
    $sdit = Unit::factory()->create(['slug' => 'sdit']);
    $editor = leftoverUser(Role::EditorKonten, $sdit);
    $admin = leftoverUser(Role::AdminUnit, $sdit);

    $faq = Faq::factory()->forUnit($sdit)->create();
    $facility = Facility::query()->create(['name' => 'Perpustakaan', 'status' => 'draft']);
    $facility->units()->attach($sdit->getKey());
    $testimonial = Testimonial::query()->create(['person_name' => 'Wali', 'person_role' => 'Orang tua', 'summary' => 'Baik.', 'status' => 'draft']);
    $testimonial->units()->attach($sdit->getKey());
    $post = Post::factory()->forUnits($sdit)->create();

    foreach ([$faq, $facility, $testimonial, $post] as $record) {
        expect(Gate::forUser($editor)->allows('delete', $record))->toBeFalse()
            ->and(Gate::forUser($editor)->allows('deleteAny', $record::class))->toBeFalse()
            ->and(Gate::forUser($admin)->allows('delete', $record))->toBeTrue()
            ->and(Gate::forUser($admin)->allows('deleteAny', $record::class))->toBeTrue();
    }
});

// Slug diganti → redirect 301 (BR-011).

it('membuat redirect 301 saat slug halaman, album, atau fasilitas terbit diganti', function (string $class, string $prefix): void {
    /** @var class-string<Page|Album|Facility> $class */
    $make = static fn (string $slug, string $status): Page|Album|Facility => match ($class) {
        Page::class => Page::factory()->create(['slug' => $slug, 'status' => $status]),
        Album::class => Album::factory()->create(['slug' => $slug, 'status' => $status]),
        Facility::class => Facility::query()->create(['name' => $slug, 'slug' => $slug, 'status' => $status]),
    };

    $published = $make('alamat-lama', 'published');
    $draft = $make('draf-lama', 'draft');

    $published->update(['slug' => 'alamat-baru']);
    $draft->update(['slug' => 'draf-baru']);

    $redirect = Redirect::query()->sole();

    expect($redirect->from_host)->toBe((string) config('tiara.domain'))
        ->and($redirect->from_path)->toBe($prefix.'alamat-lama/')
        ->and($redirect->to_url)->toBe($prefix.'alamat-baru')
        ->and($redirect->status_code)->toBe(301);

    // Kembali ke slug lama tidak boleh membentuk putaran.
    $published->update(['slug' => 'alamat-lama']);

    expect(Redirect::query()->pluck('to_url', 'from_path')->all())->toBe([$prefix.'alamat-baru/' => $prefix.'alamat-lama']);
})->with([
    'halaman' => [Page::class, '/halaman/'],
    'album' => [Album::class, '/galeri/'],
    'fasilitas' => [Facility::class, '/fasilitas/'],
]);
