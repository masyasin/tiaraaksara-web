<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\ResponsiveImageData;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\SiteSetting as Setting;
use App\Domain\Content\Models\Testimonial;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data halaman situs publik (05 §2.1 `PageData`) dari konten terbit saja
 * (BR-007, `scopePublished()` tiap model) — dipakai `PortalController` dan
 * `UnitController` untuk mengisi `window.__PAGE_DATA__` (T-025).
 *
 * Bentuknya identik untuk portal maupun halaman unit: React memilih
 * komponen dari hostname (`App.tsx`), bukan dari payload — lihat
 * `resources/js/site/data/{site,units}.ts` (fixture T-024 dengan bentuk
 * yang sama). Kecuali: `site.news` di host unit hanya berita unit itu, dan
 * halaman berita (T-028) menambah kunci `newsPage`.
 *
 * @see PageCache versi konten untuk kunci cache.
 */
final class PageDataService
{
    /**
     * Tema portal (07 §2.3, baris "Portal") — tidak disimpan di `units`
     * karena portal bukan baris unit. `paper`/`ink` global (07 §2.2),
     * sama untuk portal maupun tiap unit.
     */
    private const PORTAL_THEME = [
        'brand' => '#0E7C84',
        'deep' => '#0D4C60',
        'accent' => '#0F848C',
        'soft' => '#E6F7F9',
        'brand_dark' => '#4FC4C7',
        'soft_dark' => '#11282E',
        'night' => false,
    ];

    private const SOCIAL_LABELS = ['youtube' => 'YouTube', 'tiktok' => 'TikTok'];

    private const GLOBAL_PAPER = '255 255 255';

    private const GLOBAL_INK = '20 45 53';

    /**
     * @param  string|null  $unit  slug host unit; `null` = portal
     * @return array{site: array<string, mixed>, units: list<array<string, mixed>>}
     */
    public function build(?string $unit = null): array
    {
        return [
            'site' => $this->site($unit),
            'units' => $this->units(),
        ];
    }

    /**
     * Satu halaman daftar berita (FR-004); `null` bila nomor halaman di luar
     * jangkauan. Halaman 1 selalu ada, juga saat belum ada berita.
     *
     * @param  string|null  $unit  saringan unit (host unit atau segmen URL)
     * @return array{view: 'index', posts: list<array<string, mixed>>, meta: array{page: int, lastPage: int, total: int}, filter: array{unit: string|null}}|null
     */
    public function newsIndex(?string $unit, int $page): ?array
    {
        $perPage = max(1, (int) config('tiara.news.per_page', 12));
        $total = $this->visiblePosts($unit)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        if ($page > $lastPage) {
            return null;
        }

        return [
            'view' => 'index',
            'posts' => $this->newsCards($this->latestPosts($unit)->forPage($page, $perPage)->get(), $unit),
            'meta' => ['page' => $page, 'lastPage' => $lastPage, 'total' => $total],
            'filter' => ['unit' => $unit],
        ];
    }

    /**
     * Berita tayang untuk halaman detail; `null` bila belum tayang atau di
     * luar unit.
     */
    public function newsPost(string $slug, ?string $unit): ?Post
    {
        return $this->latestPosts($unit)->where('slug', $slug)->first();
    }

    /**
     * Detail + 3 berita terkait: yang berbagi unit lebih dulu, sisanya
     * terbaru. HTML disanitasi ulang saat render (SEC-009).
     *
     * @return array{view: 'show', post: array<string, mixed>, related: list<array<string, mixed>>}
     */
    public function newsShow(Post $post, ?string $unit): array
    {
        $unitIds = $post->units->modelKeys();

        $related = $this->visiblePosts($unit)
            ->whereKeyNot($post->getKey())
            ->with($this->newsRelations())
            ->withCount(['units as shared_units' => static fn (Builder $units): Builder => $units->whereIn('units.id', $unitIds)])
            ->orderByDesc('shared_units')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        return [
            'view' => 'show',
            'post' => [
                ...$this->newsCard($post, $unit),
                'units' => $post->units->pluck('slug')->map(static fn (mixed $s): string => (string) $s)->values()->all(),
                'html' => app(HtmlSanitizer::class)->clean((string) $post->body_html),
            ],
            'related' => $this->newsCards($related, $unit),
        ];
    }

    /**
     * Semua berita tayang untuk sitemap domain utama.
     *
     * @return list<array{slug: string, lastmod: string}>
     */
    public function newsSitemap(): array
    {
        return $this->visiblePosts(null)
            ->orderByDesc('published_at')
            ->get(['id', 'slug', 'updated_at'])
            ->map(static fn (Post $post): array => [
                'slug' => (string) $post->slug,
                'lastmod' => ($post->updated_at ?? now())->toAtomString(),
            ])
            ->values()
            ->all();
    }

    /**
     * Berita yang boleh tampil di situs (08 §4). Berita yang seluruh unitnya
     * nonaktif disembunyikan (BR-007). Di host unit hanya berita yang
     * berelasi dengan unit itu; berita yayasan (tanpa unit) tidak ikut.
     *
     * @return Builder<Post>
     */
    private function visiblePosts(?string $unit): Builder
    {
        return Post::query()
            ->published()
            ->where('published_at', '<=', now())
            ->where(static function (Builder $query): void {
                $query->whereDoesntHave('units')
                    ->orWhereHas('units', static fn (Builder $units): Builder => $units->where('is_active', true));
            })
            ->when($unit !== null, static fn (Builder $query): Builder => $query->whereHas(
                'units',
                static fn (Builder $units): Builder => $units->where('slug', $unit)->where('is_active', true),
            ));
    }

    /**
     * @return Builder<Post>
     */
    private function latestPosts(?string $unit): Builder
    {
        return $this->visiblePosts($unit)
            ->with($this->newsRelations())
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * @return array<int|string, mixed>
     */
    private function newsRelations(): array
    {
        return ['media', 'units' => static fn ($units) => $units->where('is_active', true)->orderBy('sort_order')];
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return list<array<string, mixed>>
     */
    private function newsCards(Collection $posts, ?string $unit): array
    {
        return $posts->map(fn (Post $post): array => $this->newsCard($post, $unit))->values()->all();
    }

    /**
     * `unit` = label kartu: unit yang sedang disaring, selain itu unit aktif
     * pertama; `null` = berita yayasan. Waktu ditampilkan WIB.
     *
     * @return array{slug: string, title: string, excerpt: string, unit: string|null, publishedAt: string, dateLabel: string, image: array<string, mixed>|null}
     */
    private function newsCard(Post $post, ?string $unit): array
    {
        $publishedAt = CarbonImmutable::instance($post->published_at ?? now())->setTimezone('Asia/Jakarta');

        return [
            'slug' => (string) $post->slug,
            'title' => (string) $post->title,
            'excerpt' => (string) $post->excerpt,
            'unit' => $unit ?? $post->units->first()?->slug,
            'publishedAt' => $publishedAt->toIso8601String(),
            'dateLabel' => $publishedAt->locale('id')->translatedFormat('j F Y'),
            'image' => $this->postImage($post),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function postImage(Post $post): ?array
    {
        return ResponsiveImageData::from(
            $post->getFirstMedia(MediaCollection::POST_COVER),
            $post->widthsFor(MediaCollection::POST_COVER),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function site(?string $unit): array
    {
        return [
            'rootDomain' => (string) config('tiara.domain'),
            'contact' => $this->contact(),
            'portalTheme' => $this->theme(self::PORTAL_THEME),
            'stats' => $this->stats(),
            'reasons' => $this->reasons(),
            'heroSlides' => $this->heroSlides(),
            'programs' => $this->portalPrograms(),
            'facilities' => $this->portalFacilities(),
            'testimonials' => $this->testimonials(),
            'news' => $this->news($unit),
            'faqs' => $this->portalFaqs(),
            'spmbSteps' => $this->spmbSteps(),
            'ambulance' => $this->ambulance(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contact(): array
    {
        $socials = (array) Setting::get(Setting::CONTACT_SOCIALS, []);
        $whatsapp = (string) Setting::get(Setting::CONTACT_WHATSAPP, '');

        return [
            'yayasan' => (string) Setting::get(Setting::CONTACT_YAYASAN, (string) config('app.name', 'Tiara Aksara')),
            'address' => (string) Setting::get(Setting::CONTACT_ADDRESS, ''),
            'phone' => (string) Setting::get(Setting::CONTACT_PHONE, ''),
            'whatsapp' => $whatsapp,
            'whatsappLabel' => self::localPhoneLabel($whatsapp),
            'email' => (string) Setting::get(Setting::CONTACT_EMAIL, ''),
            'hours' => (string) Setting::get(Setting::CONTACT_HOURS, ''),
            'brochure' => (string) Setting::get(Setting::CONTACT_BROCHURE, ''),
            'maps' => (string) Setting::get(Setting::CONTACT_MAPS_URL, ''),
            'appUrl' => (string) Setting::get(Setting::CONTACT_APP_URL, ''),
            'socials' => collect($socials)
                ->filter(static fn (mixed $href): bool => (string) $href !== '')
                // Ejaan label = kunci ikon di `SocialIcon.tsx`.
                ->map(static fn (mixed $href, string $key): array => ['label' => self::SOCIAL_LABELS[$key] ?? ucfirst($key), 'href' => (string) $href])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return list<array{value: int, suffix: string, label: string}>
     */
    private function stats(): array
    {
        return $this->portalBlocks('stat')
            ->map(static fn (ContentBlock $block): array => [
                'value' => (int) $block->value_num,
                'suffix' => (string) $block->value_suffix,
                'label' => (string) $block->title,
            ])
            ->all();
    }

    /**
     * @return list<array{t: string, d: string}>
     */
    private function reasons(): array
    {
        return $this->portalBlocks('reason')
            ->map(static fn (ContentBlock $block): array => [
                't' => (string) $block->title,
                'd' => (string) $block->body,
            ])
            ->all();
    }

    /**
     * Blok portal terbit satu jenis, urut tampil.
     *
     * @return Collection<int, ContentBlock>
     */
    private function portalBlocks(string $type): Collection
    {
        return ContentBlock::query()
            ->published()
            ->whereNull('unit_id')
            ->where('block_type', $type)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array{title: string, body: string, image: array<string, mixed>|null}>
     */
    private function heroSlides(): array
    {
        return $this->portalBlocks('hero')
            ->load('media')
            ->map(fn (ContentBlock $block): array => [
                'title' => (string) $block->title,
                'body' => (string) $block->body,
                'image' => $this->blockImage($block),
            ])
            ->values()
            ->all();
    }

    /**
     * Teaser "apa yang didapat di semua jenjang" (band `Jenjang`/`programs`
     * portal) — sumber blok `activity`; daftar butir direkonstruksi dari
     * `body` yang digabung seeder dengan ` • ` (lihat
     * `PrototypeContentSeeder::seedPortalBlocks` turunan `PrototypeData`).
     *
     * @return list<array{t: string, items: list<string>, image: array<string, mixed>|null}>
     */
    private function portalPrograms(): array
    {
        return $this->portalBlocks('activity')
            ->load('media')
            ->map(fn (ContentBlock $block): array => [
                't' => (string) $block->title,
                'items' => array_values(array_filter(explode(' • ', (string) $block->body), static fn (string $s): bool => $s !== '')),
                'image' => $this->blockImage($block),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function blockImage(ContentBlock $block): ?array
    {
        return ResponsiveImageData::from(
            $block->getFirstMedia(MediaCollection::BLOCK_IMAGE),
            $block->widthsFor(MediaCollection::BLOCK_IMAGE),
        );
    }

    /**
     * Galeri portal: fasilitas terbit yang diunggulkan.
     *
     * @return list<array{name: string, image: array<string, mixed>|null}>
     */
    private function portalFacilities(): array
    {
        return Facility::query()
            ->published()
            ->where('is_featured', true)
            ->with('media')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Facility $facility): array => [
                'name' => (string) $facility->name,
                'image' => ResponsiveImageData::from(
                    $facility->getFirstMedia(MediaCollection::FACILITY_PHOTO),
                    $facility->widthsFor(MediaCollection::FACILITY_PHOTO),
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function spmbSteps(): array
    {
        $steps = (array) Setting::get(Setting::SPMB_STEPS, Setting::DEFAULT_SPMB_STEPS);

        return array_values(array_map(static fn (mixed $step): string => (string) $step, $steps));
    }

    /**
     * @return array{enabled: bool, phone: string, phoneLabel: string, text: string}
     */
    private function ambulance(): array
    {
        $phone = (string) Setting::get(Setting::AMBULANCE_PHONE, '');

        return [
            'enabled' => (bool) Setting::get(Setting::AMBULANCE_ENABLED, false),
            'phone' => $phone,
            'phoneLabel' => self::localPhoneLabel($phone),
            'text' => (string) Setting::get(Setting::AMBULANCE_TEXT, ''),
        ];
    }

    /**
     * @return list<array{name: string, role: string, units: list<string>, summary: string}>
     */
    private function testimonials(): array
    {
        return Testimonial::query()
            ->published()
            ->with('units')
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Testimonial $testimonial): array => [
                'name' => (string) $testimonial->person_name,
                'role' => (string) $testimonial->person_role,
                'units' => $testimonial->units->pluck('slug')->map(static fn (mixed $s): string => (string) $s)->all(),
                'summary' => (string) $testimonial->summary,
            ])
            ->all();
    }

    /**
     * Tiga berita tayang terbaru (08 §4). Penyaringan dilakukan di query agar
     * `take(3)` menghitung baris yang benar-benar tampil.
     *
     * @return list<array{slug: string, unit: string|null, t: string, d: string, image: array<string, mixed>|null}>
     */
    private function news(?string $unit): array
    {
        return $this->latestPosts($unit)
            ->take(3)
            ->get()
            ->map(fn (Post $post): array => [
                'unit' => $unit ?? $post->units->first()?->slug,
                't' => (string) $post->title,
                'd' => (string) $post->excerpt,
                'image' => $this->postImage($post),
                'slug' => (string) $post->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * FAQ umum portal (`faqs.unit_id` NULL, 04 §5.4).
     *
     * @return list<array{q: string, a: string}>
     */
    private function portalFaqs(): array
    {
        return Faq::query()
            ->published()
            ->whereNull('unit_id')
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Faq $faq): array => ['q' => (string) $faq->question, 'a' => (string) $faq->answer])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function units(): array
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['programs', 'facilities', 'faqs', 'media'])
            ->get()
            ->map(fn (Unit $unit): array => $this->unit($unit))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function unit(Unit $unit): array
    {
        return [
            'id' => $unit->slug,
            'short' => $unit->short_name,
            'name' => $unit->name,
            'full' => $unit->full_name,
            'arabic' => $unit->arabic_name,
            'age' => $unit->age_label,
            'tagline' => $unit->tagline,
            'intro' => $unit->intro,
            'facts' => collect($unit->facts)
                ->map(static fn (array $fact): array => ['k' => (string) ($fact['label'] ?? ''), 'v' => (string) ($fact['value'] ?? '')])
                ->all(),
            'pillars' => collect($unit->pillars)
                ->map(static fn (array $pillar): array => ['t' => (string) ($pillar['title'] ?? ''), 'd' => (string) ($pillar['description'] ?? '')])
                ->all(),
            'programTitle' => $unit->program_title,
            'programs' => $unit->programs
                ->map(static fn ($program): array => [
                    't' => (string) $program->title,
                    'd' => (string) $program->description,
                    'tags' => $program->tag !== null ? [$program->tag] : null,
                ])
                ->all(),
            'dayTitle' => $unit->day_title,
            'day' => collect($unit->schedule)
                ->map(static fn (array $row): array => ['time' => (string) ($row['time'] ?? ''), 't' => (string) ($row['label'] ?? '')])
                ->all(),
            'facilities' => $unit->facilities->pluck('name')->map(static fn (mixed $n): string => (string) $n)->all(),
            'faq' => $unit->faqs
                ->map(static fn (Faq $faq): array => ['q' => (string) $faq->question, 'a' => (string) $faq->answer])
                ->all(),
            'images' => [
                'model' => $this->unitImage($unit, MediaCollection::UNIT_MODEL),
                'hero2' => $this->unitImage($unit, MediaCollection::UNIT_HERO2),
                'hero3' => $this->unitImage($unit, MediaCollection::UNIT_HERO3),
            ],
            'theme' => $this->theme((array) $unit->theme),
            'spmb' => [
                'status' => (string) $unit->spmb_status,
                'periodLabel' => (string) $unit->spmb_period_label,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function unitImage(Unit $unit, string $collection): ?array
    {
        return ResponsiveImageData::from($unit->getFirstMedia($collection), $unit->widthsFor($collection));
    }

    /**
     * Konversi tema hex (`units.theme` / konstanta portal) ke triplet RGB
     * yang dipakai komponen lewat `rgb(var(--x))` (07 §2.3 catatan akhir:
     * "dikonversi ke triplet RGB di server").
     *
     * @param  array<string, mixed>  $hex
     * @return array<string, mixed>
     */
    private function theme(array $hex): array
    {
        $theme = [
            'paper' => self::GLOBAL_PAPER,
            'ink' => self::GLOBAL_INK,
            'brand' => self::hexToRgb((string) ($hex['brand'] ?? '')),
            'deep' => self::hexToRgb((string) ($hex['deep'] ?? '')),
            'accent' => self::hexToRgb((string) ($hex['accent'] ?? '')),
            'soft' => self::hexToRgb((string) ($hex['soft'] ?? '')),
            'brandDark' => self::hexToRgb((string) ($hex['brand_dark'] ?? '')),
            'softDark' => self::hexToRgb((string) ($hex['soft_dark'] ?? '')),
        ];

        if (is_string($hex['accent_text'] ?? null) && $hex['accent_text'] !== '') {
            $theme['accentText'] = self::hexToRgb((string) $hex['accent_text']);
        }

        if ((bool) ($hex['night'] ?? false)) {
            $theme['night'] = true;
        }

        return $theme;
    }

    /**
     * `contact.whatsapp` (E.164 tanpa `+`, mis. `6281287814227`) ke label
     * lokal berspasi (`0812 8781 4227`) — tidak ada kunci pengaturan
     * terpisah untuk label ini (08 §6).
     */
    private static function localPhoneLabel(string $e164): string
    {
        if (! str_starts_with($e164, '62') || strlen($e164) < 3) {
            return $e164;
        }

        $local = '0'.substr($e164, 2);

        return trim(chunk_split($local, 4, ' '));
    }

    private static function hexToRgb(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return '0 0 0';
        }

        return sprintf('%d %d %d', hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    }
}
