<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Achievement;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Event;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Models\UnitProgram;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Data `page` (05 §2.1) untuk halaman selain beranda dan berita: halaman teks,
 * fasilitas, prestasi, galeri, agenda, unduhan, dan tambahan halaman jenjang
 * (rancangan §5.2 dan §5.3). Hanya konten terbit; konten jenjang nonaktif
 * tidak ikut (BR-007). `null` = tidak ada (404).
 */
final class SubPageDataService
{
    /**
     * Halaman bawaan beralamat pendek (`/profil`); lainnya `/halaman/{slug}`.
     *
     * @var array<string, string> slug => nama rute
     */
    public const SYSTEM_PAGES = ['profil' => 'site.profile', 'kurikulum' => 'site.curriculum', 'ambulans' => 'site.ambulance'];

    /** Agenda lewat yang masih ditampilkan; yang lebih lama tidak dipaginasi. */
    private const PAST_EVENTS = 50;

    public function __construct(
        private readonly PageDataService $pageData,
        private readonly HtmlSanitizer $sanitizer,
    ) {}

    /**
     * Data situs seandainya revisi disetujui (FR-023). Revisi diterapkan lewat
     * jalur yang sama dengan persetujuan lalu seluruhnya di-rollback.
     *
     * Event model dimatikan: pembersihan media akan menghapus berkas, dan
     * berkas tidak ikut kembali saat rollback.
     *
     * @return array<string, mixed>
     */
    public function preview(ContentRevision $revision): array
    {
        DB::beginTransaction();

        try {
            return Model::withoutEvents(fn (): array => [
                ...$this->previewData($this->applyForPreview($revision)),
                'preview' => true,
            ]);
        } finally {
            DB::rollBack();
        }
    }

    public function publishedPage(string $slug): ?Page
    {
        return Page::query()->published()->with('media')->where('slug', $slug)->first();
    }

    /**
     * Halaman teks; `profil` membawa staf yayasan. HTML disanitasi ulang saat
     * render (SEC-009).
     *
     * @return array<string, mixed>
     */
    public function page(Page $page): array
    {
        $slug = (string) $page->slug;
        $data = [
            'view' => $slug === 'profil' ? 'profile' : 'text',
            'slug' => $slug,
            'title' => (string) $page->title,
            'lead' => (string) $page->lead,
            'html' => $this->sanitizer->clean((string) $page->body_html),
            'image' => $this->pageData->imageOf($page, MediaCollection::PAGE_COVER),
        ];

        if ($slug === 'profil') {
            $data['staff'] = Staff::query()
                ->published()
                ->whereDoesntHave('units')
                ->with(['units', 'media'])
                ->orderByDesc('is_leader')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Staff $staff): array => $this->pageData->person($staff))
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * @return array{view: 'facilities', items: list<array<string, mixed>>}
     */
    public function facilities(): array
    {
        return [
            'view' => 'facilities',
            'items' => Facility::query()
                ->published()
                ->with(['media', 'units' => static fn ($units) => $units->where('is_active', true)->orderBy('units.sort_order')])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Facility $facility): array => $this->facilityCard($facility))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function facility(string $slug): ?array
    {
        $facility = Facility::query()
            ->published()
            ->with(['media', 'units' => static fn ($units) => $units->where('is_active', true)->orderBy('units.sort_order')])
            ->where('slug', $slug)
            ->first();

        if ($facility === null) {
            return null;
        }

        return [
            'view' => 'facility',
            ...$this->facilityCard($facility),
            'gallery' => $this->pageData->imagesOf($facility, MediaCollection::FACILITY_GALLERY),
        ];
    }

    /**
     * @return array{view: 'achievements', items: list<array<string, mixed>>}
     */
    public function achievements(): array
    {
        return ['view' => 'achievements', 'items' => $this->pageData->achievementCards(Achievement::query())];
    }

    /**
     * Album tanpa foto yang layak tampil tidak didaftar.
     *
     * @return array{view: 'albums', items: list<array<string, mixed>>}
     */
    public function albums(): array
    {
        $albums = $this->pageData->visibleByUnit(Album::query()->published())
            ->with(['unit', 'media'])
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        $items = [];

        foreach ($albums as $album) {
            $photos = $this->pageData->imagesOf($album, MediaCollection::ALBUM_GALLERY);

            if ($photos === []) {
                continue;
            }

            $items[] = [...$this->albumCard($album), 'cover' => $photos[0], 'count' => count($photos)];
        }

        return ['view' => 'albums', 'items' => $items];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function album(string $slug): ?array
    {
        $album = $this->pageData->visibleByUnit(Album::query()->published())
            ->with(['unit', 'media'])
            ->where('slug', $slug)
            ->first();

        if ($album === null) {
            return null;
        }

        return [
            'view' => 'album',
            ...$this->albumCard($album),
            'description' => (string) $album->description,
            'photos' => $this->pageData->imagesOf($album, MediaCollection::ALBUM_GALLERY),
        ];
    }

    /**
     * @return array{view: 'events', upcoming: list<array<string, mixed>>, past: list<array<string, mixed>>}
     */
    public function events(): array
    {
        return [
            'view' => 'events',
            'upcoming' => $this->pageData->eventCards(Event::query()->upcoming()),
            'past' => $this->pageData->eventCards(Event::query()->past()->limit(self::PAST_EVENTS)),
        ];
    }

    /**
     * @return array{view: 'downloads', items: list<array<string, mixed>>}
     */
    public function downloads(): array
    {
        return ['view' => 'downloads', 'items' => $this->pageData->downloads()];
    }

    /**
     * Tambahan halaman jenjang (rancangan §5.3); bagian kosong disembunyikan
     * oleh React.
     *
     * @return array<string, mixed>
     */
    public function unit(Unit $unit): array
    {
        $staff = $unit->staff()->with(['units' => static fn ($units) => $units->orderBy('units.sort_order'), 'media'])->get();
        $head = $staff->firstWhere('is_leader', true);

        $extracurriculars = [];

        foreach ($unit->extracurriculars ?? [] as $row) {
            $extracurriculars[] = ['name' => (string) ($row['name'] ?? ''), 'type' => (string) ($row['type'] ?? '')];
        }

        return [
            'view' => 'unit',
            'unit' => (string) $unit->slug,
            'greeting' => (string) $unit->head_greeting,
            'vision' => (string) $unit->vision,
            'missions' => self::strings($unit->missions),
            'graduateProfile' => self::strings($unit->graduate_profile),
            'subjects' => self::strings($unit->subjects),
            'extracurriculars' => $extracurriculars,
            'head' => $head === null ? null : $this->pageData->person($head),
            'staff' => $staff
                ->reject(static fn (Staff $member): bool => $head !== null && $member->is($head))
                ->map(fn (Staff $member): array => $this->pageData->person($member))
                ->values()
                ->all(),
            'achievements' => array_slice($this->pageData->achievementCards(Achievement::query()->where('unit_id', $unit->getKey())), 0, 6),
            'gallery' => $this->pageData->galleryPhotos(Album::query()->where('unit_id', $unit->getKey())),
        ];
    }

    /**
     * Alamat halaman domain utama yang berisi konten, untuk sitemap.
     *
     * @return list<string>
     */
    public function sitemapPaths(): array
    {
        $paths = [];

        foreach (Page::query()->published()->orderBy('slug')->pluck('slug') as $slug) {
            $paths[] = isset(self::SYSTEM_PAGES[$slug]) ? '/'.$slug : '/halaman/'.$slug;
        }

        $facilities = Facility::query()->published()->orderBy('slug')->pluck('slug');
        $albums = $this->pageData->visibleByUnit(Album::query()->published())
            ->whereHas('media', static fn ($media) => $media->where('collection_name', MediaCollection::ALBUM_GALLERY))
            ->orderBy('slug')
            ->pluck('slug');

        foreach (['/fasilitas' => $facilities, '/galeri' => $albums] as $base => $slugs) {
            if ($slugs->isNotEmpty()) {
                $paths[] = $base;
                array_push($paths, ...$slugs->map(static fn (mixed $slug): string => $base.'/'.$slug)->values()->all());
            }
        }

        $lists = [
            '/prestasi' => $this->pageData->visibleByUnit(Achievement::query()->published()),
            '/agenda' => $this->pageData->visibleByUnit(Event::query()->published()),
            '/unduhan' => $this->pageData->visibleByUnit(Download::query()->published()),
        ];

        foreach ($lists as $path => $query) {
            if ($query->exists()) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    private function applyForPreview(ContentRevision $revision): ?Model
    {
        $class = ContentRevision::MORPH_MAP[$revision->revisable_type] ?? null;

        if ($class === null || $revision->revisable_id === null) {
            return null;
        }

        $entity = $class::query()->withoutGlobalScopes()->find($revision->revisable_id);

        if (! $entity instanceof Model || ! $entity instanceof RevisionableModel) {
            return null;
        }

        $snapshot = $revision->snapshotData();
        $entity->applyRevisionSnapshot($snapshot);

        if ($entity->hasAttribute('status')) {
            $hidden = in_array($revision->action, [RevisionAction::Delete, RevisionAction::Unpublish], true);
            $entity->setAttribute('status', $hidden ? 'draft' : 'published');
        }

        // Berita terjadwal atau belum pernah terbit ditampilkan seolah tayang.
        if ($entity instanceof Post && ($entity->published_at === null || $entity->published_at->isFuture())) {
            $entity->setAttribute('published_at', now());
        }

        $entity->save();
        $entity->syncRevisionRelations($snapshot);

        return $entity;
    }

    /**
     * Halaman tempat isi revisi terlihat. Entitas yang tidak lagi tampil
     * (ditarik, atau jenjang nonaktif) jatuh ke beranda atau daftarnya.
     *
     * @return array<string, mixed>
     */
    private function previewData(?Model $entity): array
    {
        $unitId = match (true) {
            $entity instanceof Unit => (int) $entity->getKey(),
            $entity instanceof UnitProgram, $entity instanceof ContentBlock, $entity instanceof Faq, $entity instanceof Announcement => (int) $entity->getAttribute('unit_id'),
            $entity instanceof Staff => $entity->unitIds()[0] ?? 0,
            default => 0,
        };
        $unit = $unitId === 0 ? null : Unit::query()->where('is_active', true)->find($unitId);

        if ($unit !== null) {
            return [...$this->pageData->build((string) $unit->slug), 'page' => $this->unit($unit)];
        }

        $data = $this->pageData->build();

        if ($entity instanceof Post) {
            $post = $this->pageData->newsPost((string) $entity->slug, null);

            return $post === null ? $data : [...$data, 'newsPage' => $this->pageData->newsShow($post, null)];
        }

        $page = match (true) {
            $entity instanceof Page => ($found = $this->publishedPage((string) $entity->slug)) === null ? null : $this->page($found),
            $entity instanceof Facility => $this->facility((string) $entity->slug) ?? $this->facilities(),
            $entity instanceof Album => $this->album((string) $entity->slug) ?? $this->albums(),
            $entity instanceof Achievement => $this->achievements(),
            $entity instanceof Event => $this->events(),
            $entity instanceof Download => $this->downloads(),
            $entity instanceof Staff => ($found = $this->publishedPage('profil')) === null ? null : $this->page($found),
            default => null,
        };

        return $page === null ? $data : [...$data, 'page' => $page];
    }

    /**
     * @return array<string, mixed>
     */
    private function facilityCard(Facility $facility): array
    {
        return [
            'slug' => (string) $facility->slug,
            'name' => (string) $facility->name,
            'description' => (string) $facility->description,
            'units' => $facility->units->pluck('slug')->map(static fn (mixed $s): string => (string) $s)->values()->all(),
            'image' => $this->pageData->facilityCover($facility),
        ];
    }

    /**
     * @return array{slug: string, title: string, category: string, dateLabel: string, unit: string|null}
     */
    private function albumCard(Album $album): array
    {
        return [
            'slug' => (string) $album->slug,
            'title' => (string) $album->title,
            'category' => $album->category->label(),
            'dateLabel' => $album->event_date === null ? '' : PageDataService::dateRangeLabel($album->event_date),
            'unit' => $album->unit?->slug,
        ];
    }

    /**
     * @param  array<mixed>|null  $values
     * @return list<string>
     */
    private static function strings(?array $values): array
    {
        return array_values(array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $values ?? []));
    }
}
