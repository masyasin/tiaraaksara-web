<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Testimonial;
use App\Filament\Resources\Facilities\Pages\ListFacilities;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\PortalBlocks\Pages\ListPortalBlocks;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
    $this->disableVite();

    $user = User::factory()->create(['all_units' => true, 'must_change_password' => false]);
    $user->assignRole(Role::SuperAdmin->value);
    $this->actingAs($user);
});

// Daftar kosong tidak pernah menjalankan formatter kolom, jadi setiap tabel diisi baris.
it('menampilkan daftar berisi baris dengan label status', function (string $page, Closure $make): void {
    /** @var Model $draft */
    $draft = $make(PublishStatus::Draft);
    /** @var Model $published */
    $published = $make(PublishStatus::Published);

    Livewire::test($page)
        ->assertCanSeeTableRecords([$draft, $published])
        ->assertTableColumnFormattedStateSet('status', 'Draf', record: $draft)
        ->assertTableColumnFormattedStateSet('status', 'Terbit', record: $published);
})->with([
    'FAQ' => [ListFaqs::class, fn (PublishStatus $status): Model => Faq::factory()->create(['unit_id' => null, 'status' => $status])],
    'fasilitas' => [ListFacilities::class, fn (PublishStatus $status): Model => Facility::query()->create([
        'name' => 'Perpustakaan '.$status->value,
        'status' => $status,
        'sort_order' => 1,
    ])],
    'testimoni' => [ListTestimonials::class, fn (PublishStatus $status): Model => Testimonial::query()->create([
        'person_name' => 'Wali '.$status->value,
        'person_role' => 'Wali murid',
        'summary' => 'Sekolahnya nyaman.',
        'consent_on_file' => true,
        'status' => $status,
        'sort_order' => 1,
    ])],
    'blok portal' => [ListPortalBlocks::class, fn (PublishStatus $status): Model => ContentBlock::query()->create([
        'unit_id' => null,
        'block_type' => 'reason',
        'title' => 'Alasan '.$status->value,
        'body' => 'Isi',
        'status' => $status,
        'sort_order' => 1,
    ])],
]);
