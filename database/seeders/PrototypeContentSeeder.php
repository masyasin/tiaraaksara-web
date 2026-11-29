<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Testimonial;
use App\Domain\Content\Models\UnitProgram;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Konten prototipe v5.1 (04 §8): program, blok portal, FAQ, fasilitas, dan
 * berita terbit; testimoni **draft** karena izin publikasi belum ada
 * (BR-004). Idempoten lewat kunci alami tiap tabel.
 */
final class PrototypeContentSeeder extends Seeder
{
    public function run(): void
    {
        $units = Unit::query()->get()->keyBy('slug');

        foreach (PrototypeData::units() as $data) {
            $unit = $units->get((string) $data['id']);

            if (! $unit instanceof Unit) {
                continue;
            }

            $this->seedPrograms($unit, $data);
            $this->seedFaqs($unit, $data);
        }

        $this->seedPortalBlocks();
        $this->seedFacilities($units);
        $this->seedTestimonials($units);
        $this->seedPosts($units);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedPrograms(Unit $unit, array $data): void
    {
        foreach (is_array($data['programs'] ?? null) ? $data['programs'] : [] as $index => $program) {
            if (! is_array($program)) {
                continue;
            }

            $tags = is_array($program['tags'] ?? null) ? $program['tags'] : [];
            $tag = isset($tags[0]) && is_string($tags[0]) ? $tags[0] : null;

            UnitProgram::query()->updateOrCreate(
                ['unit_id' => $unit->getKey(), 'title' => Str::limit((string) ($program['t'] ?? ''), 100, '')],
                [
                    'description' => Str::limit((string) ($program['d'] ?? ''), 400, ''),
                    'tag' => $tag !== null ? Str::limit($tag, 30, '') : null,
                    'sort_order' => (int) $index,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedFaqs(Unit $unit, array $data): void
    {
        foreach (is_array($data['faq'] ?? null) ? $data['faq'] : [] as $index => $faq) {
            if (! is_array($faq)) {
                continue;
            }

            Faq::query()->updateOrCreate(
                ['unit_id' => $unit->getKey(), 'question' => Str::limit((string) ($faq['q'] ?? ''), 200, '')],
                [
                    'answer' => (string) ($faq['a'] ?? ''),
                    'status' => 'published',
                    'sort_order' => (int) $index,
                ],
            );
        }
    }

    private function seedPortalBlocks(): void
    {
        foreach (PrototypeData::portalBlocks() as $block) {
            ContentBlock::query()->updateOrCreate(
                [
                    'unit_id' => null,
                    'block_type' => (string) $block['block_type'],
                    'title' => Str::limit((string) $block['title'], 120, ''),
                ],
                [
                    'body' => isset($block['body']) ? Str::limit((string) $block['body'], 600, '') : null,
                    'value_num' => isset($block['value_num']) ? (int) $block['value_num'] : null,
                    'value_suffix' => isset($block['value_suffix']) ? (string) $block['value_suffix'] : null,
                    'label_small' => isset($block['label_small']) ? Str::limit((string) $block['label_small'], 40, '') : null,
                    'status' => 'published',
                    'sort_order' => (int) $block['sort_order'],
                ],
            );
        }
    }

    /**
     * @param  Collection<string, Unit>  $units
     */
    private function seedFacilities($units): void
    {
        $site = PrototypeData::site();

        foreach (is_array($site['facilities'] ?? null) ? $site['facilities'] : [] as $index => $name) {
            if (! is_string($name)) {
                continue;
            }

            $facility = Facility::query()->updateOrCreate(
                ['name' => Str::limit($name, 80, '')],
                [
                    'description' => null,
                    'is_featured' => $index < 3,
                    'status' => 'published',
                    'sort_order' => (int) $index,
                ],
            );

            $attached = [];

            foreach (PrototypeData::units() as $data) {
                $unit = $units->get((string) $data['id']);

                if (! $unit instanceof Unit) {
                    continue;
                }

                $names = is_array($data['facilities'] ?? null) ? $data['facilities'] : [];

                if (in_array($name, $names, true)) {
                    $attached[$unit->getKey()] = ['sort_order' => (int) $index];
                }
            }

            $facility->units()->sync($attached);
        }
    }

    /**
     * @param  Collection<string, Unit>  $units
     */
    private function seedTestimonials($units): void
    {
        $site = PrototypeData::site();
        $rows = is_array($site['testimonials'] ?? null) ? $site['testimonials'] : [];

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $testimonial = Testimonial::query()->updateOrCreate(
                ['person_name' => Str::limit((string) ($row['name'] ?? ''), 100, '')],
                [
                    'person_role' => Str::limit((string) ($row['role'] ?? ''), 100, ''),
                    'summary' => Str::limit((string) ($row['summary'] ?? ''), 300, ''),
                    'consent_on_file' => false,
                    'status' => 'draft',
                    'sort_order' => (int) $index,
                ],
            );

            $ids = [];

            foreach (is_array($row['units'] ?? null) ? $row['units'] : [] as $slug) {
                $unit = $units->get((string) $slug);

                if ($unit instanceof Unit) {
                    $ids[] = $unit->getKey();
                }
            }

            $testimonial->units()->sync($ids);
        }
    }

    /**
     * @param  Collection<string, Unit>  $units
     */
    private function seedPosts($units): void
    {
        $site = PrototypeData::site();
        $rows = is_array($site['news'] ?? null) ? $site['news'] : [];

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = Str::limit((string) ($row['t'] ?? ''), 200, '');
            $summary = Str::limit((string) ($row['d'] ?? ''), 300, '');
            $slug = Str::limit(Str::slug($title), 160, '');
            $unit = $units->get((string) ($row['unit'] ?? ''));

            $post = Post::query()->firstOrNew(['slug' => $slug]);

            if (! $post->exists) {
                $post->public_id = (string) Str::ulid();
            }

            $post->fill([
                'title' => $title,
                'excerpt' => $summary,
                'body_html' => '<p>'.e($summary).'</p>',
                'status' => 'published',
                'published_at' => $post->published_at ?? now()->subDays($index + 1),
                'seo_title' => Str::limit($title, 70, ''),
                'seo_description' => $summary,
            ])->save();

            if ($unit instanceof Unit) {
                $post->units()->sync([$unit->getKey()]);
            }
        }
    }
}
