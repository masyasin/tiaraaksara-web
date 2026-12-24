<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\UnitProgram;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;

/**
 * 39 foto prototipe + 2 foto fasilitas situs ke koleksi media 05 §3.3 (04 §8, T-014).
 *
 * Menggunakan jalur yang sama dengan unggahan panel (`MediaValidator` +
 * `storeValidatedPhoto`) sehingga konversi WebP, LQIP, dan alt ikut dibuat.
 * Idempoten: koleksi yang sudah berisi berkas dilewati, jadi `db:seed` kedua
 * tidak menggandakan media maupun memperlambat seed.
 */
final class PrototypeMediaSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const FACILITY_PHOTOS = [
        'Bank Mini & Tiara Mart' => 'fac-bankmini',
        'Kolam renang' => 'fac-kolam',
        'Laboratorium' => 'fac-lab',
        'Lapangan' => 'fac-lapangan',
        'Mushola' => 'fac-mushola',
        'Perpustakaan' => 'fac-perpus',
        'Taman bermain' => 'fac-taman',
        'Unit kesehatan sekolah' => 'fac-uks',
        'Gazebo' => 'fac-gazebo',
    ];

    public function run(): void
    {
        foreach (Unit::query()->get() as $unit) {
            $slug = $unit->slug;
            $cutout = $slug !== 'pesantren';

            if ($cutout) {
                $this->attach($unit, $slug, MediaCollection::UNIT_MODEL, 'Siswa '.$unit->name);
                $this->attach($unit, $slug.'-2', MediaCollection::UNIT_HERO2, 'Kegiatan belajar '.$unit->name);
                $this->attach($unit, $slug.'-3', MediaCollection::UNIT_HERO3, 'Kegiatan '.$unit->name);

                continue;
            }

            // Pesantren memakai hero malam tanpa cutout; foto utamanya masuk
            // hero2. Foto ketiga menempel ke program pertama agar tetap terpakai.
            $this->attach($unit, $slug, MediaCollection::UNIT_HERO2, 'Suasana pesantren Tiara Aksara');
            $this->attach($unit, $slug.'-2', MediaCollection::UNIT_HERO3, 'Kegiatan pesantren Tiara Aksara');

            $program = UnitProgram::query()->where('unit_id', $unit->getKey())->orderBy('sort_order')->first();

            if ($program instanceof UnitProgram) {
                $this->attach($program, $slug.'-3', MediaCollection::PROGRAM_PHOTO, 'Kegiatan pesantren Tiara Aksara');
            }
        }

        foreach (Facility::query()->get() as $facility) {
            $key = self::FACILITY_PHOTOS[$facility->name] ?? null;

            if ($key !== null) {
                $this->attach($facility, $key, MediaCollection::FACILITY_PHOTO, $facility->name.' Tiara Aksara');
            }
        }

        foreach (PrototypeData::portalBlocks() as $block) {
            $key = $block['photo'] ?? null;

            if (! is_string($key)) {
                continue;
            }

            $model = ContentBlock::query()
                ->whereNull('unit_id')
                ->where('block_type', $block['block_type'])
                ->where('title', $block['title'])
                ->first();

            if ($model instanceof ContentBlock) {
                $this->attach($model, $key, MediaCollection::BLOCK_IMAGE, (string) ($block['alt'] ?? $block['title']));
            }
        }

        $covers = ['news-1', 'news-2', 'news-3'];
        $posts = Post::query()->orderBy('published_at')->get();

        foreach ($posts->values() as $index => $post) {
            $key = $covers[$index] ?? null;

            if ($key !== null) {
                $this->attach($post, $key, MediaCollection::POST_COVER, $post->title);
            }
        }
    }

    private function attach(Model&HasMedia $model, string $key, string $collection, string $alt): void
    {
        if ($model->getMedia($collection)->isNotEmpty()) {
            return;
        }

        $path = PrototypeData::photoPath($key);

        if ($path === null) {
            return;
        }

        $store = [$model, 'storeValidatedPhoto'];

        if (! is_callable($store)) {
            return;
        }

        $file = new UploadedFile($path, basename($path), 'image/webp', null, true);
        $info = app(MediaValidator::class)->inspect($file, $collection);

        $store($file, $collection, $info, $alt);
    }
}
