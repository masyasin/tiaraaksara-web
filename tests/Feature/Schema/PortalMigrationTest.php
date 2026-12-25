<?php

declare(strict_types=1);

use App\Domain\Content\Models\ContentBlock;
use App\Models\Unit;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi portal dinamis (rancangan §6) harus aditif: data yang sudah ada
 * tetap utuh. `DatabaseMigrations`, bukan `RefreshDatabase`, karena DDL
 * menutup transaksi uji di MariaDB.
 */
uses(DatabaseMigrations::class);

/**
 * Migrasi portal dijalankan langsung (bukan `--step`), agar uji tidak berubah
 * arti bila ada migrasi yang lebih baru.
 */
function pmMigrate(string $direction): void
{
    $names = ['2026_12_25_000002_add_portal_columns', '2026_12_25_000003_create_portal_content_tables'];

    foreach ($direction === 'down' ? array_reverse($names) : $names as $name) {
        (require database_path("migrations/{$name}.php"))->{$direction}();
    }
}

function pmRollbackPortal(): void
{
    pmMigrate('down');

    expect(Schema::hasColumn('facilities', 'slug'))->toBeFalse()
        ->and(Schema::hasTable('pages'))->toBeFalse();
}

it('mempertahankan data lama dan mengisi slug fasilitas saat migrasi naik', function (): void {
    $unit = Unit::factory()->create(['slug' => 'sdit', 'tagline' => 'Tagline lama']);

    pmRollbackPortal();

    $ids = [];

    foreach (['Lab Komputer', 'Lab Komputer', '★'] as $position => $name) {
        $ids[] = DB::table('facilities')->insertGetId([
            'name' => $name,
            'status' => 'published',
            'sort_order' => $position,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    DB::table('unit_facilities')->insert(['unit_id' => $unit->getKey(), 'facility_id' => $ids[0]]);

    $blockId = DB::table('content_blocks')->insertGetId([
        'block_type' => 'reason',
        'title' => 'Alasan lama',
        'body' => 'Isi lama',
        'status' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    pmMigrate('up');

    expect(DB::table('facilities')->orderBy('id')->pluck('slug')->all())
        ->toBe(['lab-komputer', 'lab-komputer-2', 'fasilitas'])
        ->and(DB::table('facilities')->orderBy('id')->pluck('name')->all())
        ->toBe(['Lab Komputer', 'Lab Komputer', '★'])
        ->and(DB::table('unit_facilities')->count())->toBe(1)
        ->and(DB::table('units')->value('tagline'))->toBe('Tagline lama')
        ->and(DB::table('units')->value('vision'))->toBeNull();

    $block = DB::table('content_blocks')->where('id', $blockId)->first();

    expect($block->block_type)->toBe('reason')
        ->and($block->title)->toBe('Alasan lama')
        ->and($block->body)->toBe('Isi lama')
        ->and($block->link_url)->toBeNull();
});

it('menerima empat jenis blok baru setelah migrasi', function (string $type): void {
    $block = ContentBlock::query()->create([
        'block_type' => $type,
        'title' => 'Blok '.$type,
        'status' => 'draft',
    ]);

    expect($block->fresh()?->getAttribute('block_type'))->toBe($type);
})->with(['section', 'partner', 'curriculum', 'video']);

it('bisa dimundurkan walau sudah ada blok jenis baru', function (): void {
    ContentBlock::query()->create(['block_type' => 'partner', 'title' => 'Mitra', 'status' => 'draft']);
    ContentBlock::query()->create(['block_type' => 'reason', 'title' => 'Alasan', 'status' => 'draft']);

    pmRollbackPortal();

    expect(DB::table('content_blocks')->pluck('title')->all())->toBe(['Alasan']);

    pmMigrate('up');
});

it('tidak menyediakan kolom data pribadi staf', function (): void {
    expect(Schema::getColumnListing('staff'))->toBe([
        'id', 'name', 'position', 'is_leader', 'status', 'sort_order',
        'lock_version', 'created_by', 'updated_by', 'created_at', 'updated_at',
    ]);
});
