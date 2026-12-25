<?php

declare(strict_types=1);

use App\Domain\Content\Models\ContentRevision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('memberi setiap model konten alias morph yang tetap, apa pun urutan boot-nya', function (): void {
    // Semua di-boot dulu: alias tidak boleh bergantung pada model yang terakhir di-boot.
    $models = array_map(static fn (string $class): Model => new $class, ContentRevision::MORPH_MAP);

    foreach ($models as $alias => $model) {
        expect($model->getMorphClass())->toBe($alias)
            ->and(Relation::getMorphedModel($alias))->toBe($model::class);
    }
});

it('menyeragamkan model_type media lama dari nama kelas menjadi alias', function (): void {
    // Hanya alias yang sudah ada saat migrasi itu dirilis; jenis konten yang
    // ditambahkan kemudian tidak pernah tersimpan sebagai nama kelas.
    $legacy = array_slice(ContentRevision::MORPH_MAP, 0, 7, true);
    $types = [...array_values($legacy), 'post', 'App\\Models\\User'];

    foreach ($types as $position => $type) {
        DB::table('media')->insert([
            'model_type' => $type,
            'model_id' => $position + 1,
            'collection_name' => 'photo',
            'name' => 'foto',
            'file_name' => 'foto.jpg',
            'disk' => 'public',
            'size' => 1,
            'manipulations' => '[]',
            'custom_properties' => '[]',
            'generated_conversions' => '[]',
            'responsive_images' => '[]',
        ]);
    }

    $migration = require database_path('migrations/2026_12_25_000001_normalize_media_model_type.php');
    $migration->up();

    expect(DB::table('media')->orderBy('model_id')->pluck('model_type')->all())
        ->toBe([...array_keys($legacy), 'post', 'App\\Models\\User']);
});
