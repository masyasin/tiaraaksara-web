<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Exceptions\MediaException;
use App\Domain\Content\Media\LqipGenerator;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaInfo;
use App\Domain\Content\Media\MediaValidator;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\Redirect;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Impor situs WordPress lama (T-031, rancangan portal §9).
 *
 * Idempoten: berita dikenali dari `legacy_wp_id`, album dari slug, foto
 * fasilitas dari galeri/revisi yang sudah ada, redirect dari alamat asal.
 * Yang sudah ada tidak pernah disentuh lagi, sehingga suntingan admin aman.
 * Semua berkas masuk lewat media library (`media-library:clean` menghapus
 * folder tanpa record).
 *
 * @phpstan-type Ref array{key: string, id: int|null, url: string}
 * @phpstan-type Pick array{url: string, bytes: int}
 * @phpstan-type Download array{file: UploadedFile, info: MediaInfo}
 */
final class WordpressImporter
{
    private const DECORATIVE = '/^(?:star|piala|logo|icon)[-_0-9]*\./i';

    /** Lebar gambar isi berita; yang lebih kecil dipakai apa adanya. */
    private const INLINE_WIDTH = 960;

    private WordpressReport $report;

    private bool $dryRun = true;

    /** @var list<string> */
    private array $temporary = [];

    public function __construct(
        private readonly WordpressClient $client,
        private readonly WordpressMedia $media,
        private readonly WordpressHtml $html,
        private readonly MediaValidator $validator,
        private readonly PostSlugger $slugger,
        private readonly SubmitRevision $submit,
        private readonly WordpressLedger $ledger,
    ) {
        $this->report = new WordpressReport;
    }

    public function run(bool $dryRun, ?User $submitter, string $host = WordpressClient::CANONICAL_HOST): WordpressReport
    {
        $this->client->useHost($host);
        $this->report = new WordpressReport;
        $this->dryRun = $dryRun;
        $this->ledger->reload();
        $this->media->load($this->client);

        $categories = $this->client->all('wp/v2/categories', ['_fields' => 'id,slug,name,link']);
        $posts = $this->client->all('wp/v2/posts', [
            'orderby' => 'id',
            'order' => 'asc',
            '_fields' => 'id,date_gmt,slug,link,title,content,excerpt,featured_media,categories',
        ]);
        $pages = $this->client->all('wp/v2/pages', ['_fields' => 'id,slug,link']);
        $pageIds = [];

        foreach ($pages as $page) {
            $pageIds[(string) ($page['slug'] ?? '')] = (int) ($page['id'] ?? 0);
        }

        $this->importPosts($posts, $categories);
        $this->importFacilities($pageIds, $submitter);
        $this->importAlbums($pageIds);
        $this->importRedirects($pages, $categories);

        return $this->report;
    }

    // ---------------------------------------------------------------- Berita

    /**
     * @param  list<array<mixed>>  $posts
     * @param  list<array<mixed>>  $categories
     */
    private function importPosts(array $posts, array $categories): void
    {
        $categoryUnits = [];

        foreach ($categories as $category) {
            $categoryUnits[(int) ($category['id'] ?? 0)] = WordpressMap::unitForCategory((string) ($category['name'] ?? ''));
        }

        $unitIds = Unit::query()->pluck('id', 'slug')->all();

        foreach ($posts as $raw) {
            $legacy = (int) ($raw['id'] ?? 0);

            if ($this->ledger->has('post:'.$legacy)
                || Post::query()->withoutGlobalScopes()->where('legacy_wp_id', $legacy)->exists()) {
                $this->report->add('berita_sudah_ada');

                continue;
            }

            $units = [];

            foreach ((array) ($raw['categories'] ?? []) as $category) {
                $slug = $categoryUnits[(int) $category] ?? null;

                if ($slug !== null && isset($unitIds[$slug])) {
                    $units[(int) $unitIds[$slug]] = true;
                }
            }

            try {
                $this->importPost($raw, array_keys($units));
            } catch (WordpressException $exception) {
                $this->report->add('berita_gagal');
                $this->report->failure('Berita '.$legacy.' ditunda', $exception);
            } catch (Throwable $exception) {
                // Transaksi berita dibatalkan, catatannya ikut batal.
                $this->ledger->reload();
                report($exception);
                $this->report->add('berita_gagal');
                $this->report->note('Berita '.$legacy.' gagal disimpan: '.$exception->getMessage());
            } finally {
                $this->cleanUp();
            }
        }
    }

    /**
     * @param  array<mixed>  $raw
     * @param  list<int>  $unitIds
     */
    private function importPost(array $raw, array $unitIds): void
    {
        $legacy = (int) ($raw['id'] ?? 0);
        $content = (string) data_get($raw, 'content.rendered', '');
        $title = $this->text((string) data_get($raw, 'title.rendered', ''), 200) ?: 'Berita';
        $refs = [];

        foreach ($this->html->images($content) as $ref) {
            $refs[$ref['key']] = $ref;
        }

        /** @var array<string, Pick> $inline */
        $inline = [];

        foreach ($refs as $key => $ref) {
            $pick = $this->choose($ref['id'], $ref['url']);

            if ($pick !== null) {
                $inline[$key] = $pick;
            }
        }

        $featured = (int) ($raw['featured_media'] ?? 0);
        // Sampul tak bisa diakses di situs lama: pakai gambar pertama di isi.
        $cover = ($featured > 0 ? $this->choose($featured, '') : null) ?? array_first($inline);

        $all = $cover === null ? [] : [$cover['url'] => $cover];

        foreach ($inline as $pick) {
            $all[$pick['url']] = $pick;
        }

        if ($this->dryRun) {
            $this->report->add('berita_baru');
            $this->report->add('gambar_berita', count($all));
            $this->report->bytes += array_sum(array_column($all, 'bytes'));
            $this->redirect((string) ($raw['link'] ?? ''), '/berita/'.$legacy);

            return;
        }

        $files = $this->download($all, MediaCollection::POST_INLINE);

        DB::transaction(function () use ($raw, $legacy, $content, $title, $unitIds, $inline, $cover, $files): void {
            $post = new Post([
                'slug' => $this->slugger->unique(rawurldecode((string) ($raw['slug'] ?? '')) ?: $title),
                'title' => $title,
                'excerpt' => '',
                'body_html' => '',
                'status' => PostStatus::Published,
                'published_at' => CarbonImmutable::parse((string) ($raw['date_gmt'] ?? 'now'), 'UTC'),
                'legacy_wp_id' => $legacy,
                'legacy_path' => Str::limit((string) parse_url((string) ($raw['link'] ?? ''), PHP_URL_PATH), 255, ''),
            ]);
            $post->save();
            $post->units()->sync($unitIds);

            $number = 0;

            if ($cover !== null && isset($files[$cover['url']])) {
                $this->store($post, $files[$cover['url']], MediaCollection::POST_COVER, $title, ++$number);
            }

            /** @var array<string, array{src: string, alt: string, width: int, height: int}> $stored */
            $stored = [];
            /** @var array<string, array{src: string, alt: string, width: int, height: int}> $images */
            $images = [];

            foreach ($inline as $key => $pick) {
                $url = $pick['url'];

                if (! isset($stored[$url]) && isset($files[$url])) {
                    $media = $this->store($post, $files[$url], MediaCollection::POST_INLINE, $title, ++$number);

                    if ($media !== null) {
                        $stored[$url] = $this->inlineImage($media, $files[$url]['info']);
                    }
                }

                if (isset($stored[$url])) {
                    $images[$key] = $stored[$url];
                }
            }

            $body = $this->html->convert($content, static fn (array $ref): ?array => $images[$ref['key']] ?? null);
            $excerpt = $this->text((string) data_get($raw, 'excerpt.rendered', ''), 300)
                ?: $this->text($body, 300);

            $post->fill(['body_html' => $body, 'excerpt' => $excerpt])->save();
            $this->ledger->add('post:'.$legacy);
            $this->redirect((string) ($raw['link'] ?? ''), '/berita/'.$post->slug);
        });

        $this->report->add('berita_baru');
        $this->report->add('gambar_berita', count($files));
        $this->report->bytes += array_sum(array_column(array_intersect_key($all, $files), 'bytes'));
    }

    /**
     * @return array{src: string, alt: string, width: int, height: int}
     */
    private function inlineImage(Media $media, MediaInfo $info): array
    {
        $shrink = $info->width > self::INLINE_WIDTH;
        $width = $shrink ? self::INLINE_WIDTH : $info->width;

        return [
            // Relatif `/storage/…`: CSP `img-src 'self'`.
            'src' => (string) parse_url($media->getUrl($shrink ? 'w'.self::INLINE_WIDTH : ''), PHP_URL_PATH),
            'alt' => (string) $media->getCustomProperty('alt'),
            'width' => $width,
            'height' => (int) round($info->height * $width / $info->width),
        ];
    }

    // ------------------------------------------------------ Fasilitas, album

    /**
     * Fasilitas terbit tidak punya keadaan draf, jadi fotonya diajukan sebagai
     * revisi: koleksi `pending` sampai disetujui (ADR-005).
     *
     * @param  array<string, int>  $pageIds
     */
    private function importFacilities(array $pageIds, ?User $submitter): void
    {
        foreach (WordpressMap::FACILITY_PAGES as $page => $slug) {
            if (! isset($pageIds[$page])) {
                continue;
            }

            $facility = Facility::query()->withoutGlobalScopes()->where('slug', $slug)->first();

            if (! $facility instanceof Facility) {
                $this->report->add('fasilitas_dilewati');
                $this->report->note('Fasilitas "'.$slug.'" tidak ada; foto halaman "'.$page.'" dilewati.');

                continue;
            }

            $proposed = ContentRevision::query()
                ->where('revisable_type', Facility::revisionAlias())
                ->where('revisable_id', $facility->getKey())
                ->where('note', WordpressMap::NOTE)
                ->exists();

            if ($proposed
                || $this->ledger->has('facility:'.$slug)
                || $facility->getMedia(MediaCollection::FACILITY_GALLERY)->isNotEmpty()) {
                $this->report->add('fasilitas_sudah_ada');

                continue;
            }

            try {
                $this->importFacility($facility, $pageIds[$page], $submitter);
            } catch (WordpressException $exception) {
                $this->report->add('fasilitas_dilewati');
                $this->report->failure('Foto fasilitas "'.$slug.'" ditunda', $exception);
            } finally {
                $this->cleanUp();
            }
        }
    }

    private function importFacility(Facility $facility, int $pageId, ?User $submitter): void
    {
        $photos = $this->pagePhotos($pageId);
        $published = $facility->getAttribute('status') === PublishStatus::Published;
        $name = (string) $facility->getAttribute('name');

        if ($photos === []) {
            return;
        }

        if (! $this->dryRun && $published) {
            if (! $submitter instanceof User) {
                $this->report->add('fasilitas_dilewati');
                $this->report->note('Foto "'.$name.'" dilewati: tidak ada akun pengaju (buat Super Admin atau pakai --pengaju).');

                return;
            }

            // `SubmitRevision` menimpa revisi menunggu milik pengaju yang sama.
            if (ContentRevision::query()->forEntity(Facility::revisionAlias(), (int) $facility->getKey())
                ->submitted()->where('submitted_by', $submitter->getKey())->exists()) {
                $this->report->add('fasilitas_dilewati');
                $this->report->note('Foto "'.$name.'" dilewati: masih ada revisi menunggu milik pengaju.');

                return;
            }
        }

        if ($this->dryRun) {
            $this->report->add('foto_fasilitas', count($photos));
            $this->report->bytes += array_sum(array_column($photos, 'bytes'));

            return;
        }

        $files = $this->download($photos, MediaCollection::FACILITY_GALLERY);

        if ($files === []) {
            return;
        }

        DB::transaction(function () use ($facility, $files, $name, $published, $submitter): void {
            $collection = $published ? MediaCollection::PENDING : MediaCollection::FACILITY_GALLERY;
            $current = [];

            foreach ([MediaCollection::FACILITY_PHOTO, MediaCollection::FACILITY_GALLERY] as $existing) {
                $current[$existing] = array_values($facility->getMedia($existing)
                    ->map(static fn (Media $media): int => (int) $media->getKey())
                    ->all());
            }

            $number = 0;

            foreach ($files as $download) {
                $media = $this->store($facility, $download, $collection, $name, ++$number);

                if ($media === null) {
                    continue;
                }

                $current[MediaCollection::FACILITY_GALLERY][] = (int) $media->getKey();

                // Koleksi `pending` bukan koleksi foto, jadi LQIP dibuat di sini.
                if ($published && ($lqip = LqipGenerator::fromFile($media->getPath())) !== null) {
                    $media->setCustomProperty('lqip', $lqip)->save();
                }
            }

            if ($published && $submitter instanceof User) {
                $this->submit->handle(
                    $facility,
                    $submitter,
                    RevisionAction::Update,
                    WordpressMap::NOTE,
                    ['attributes' => [], 'pivots' => [], 'media' => $current],
                );
            }

            $this->ledger->add('facility:'.$facility->getAttribute('slug'));
        });

        $this->report->add('foto_fasilitas', count($files));
        $this->report->bytes += array_sum(array_column(array_intersect_key($photos, $files), 'bytes'));
    }

    /**
     * @param  array<string, int>  $pageIds
     */
    private function importAlbums(array $pageIds): void
    {
        /** @var array<string, true> $claimed */
        $claimed = [];
        $order = 0;

        foreach (WordpressMap::ALBUM_PAGES as $slug => [$title, $category]) {
            $order++;

            if (! isset($pageIds[$slug])) {
                continue;
            }

            try {
                $photos = array_diff_key($this->pagePhotos($pageIds[$slug]), $claimed);
                $claimed += array_fill_keys(array_keys($photos), true);

                if ($this->ledger->has('album:'.$slug)
                    || Album::query()->withoutGlobalScopes()->where('slug', $slug)->exists()) {
                    $this->report->add('album_sudah_ada');

                    continue;
                }

                if ($photos === []) {
                    continue;
                }

                if ($this->dryRun) {
                    $this->report->add('album_baru');
                    $this->report->add('foto_album', count($photos));
                    $this->report->bytes += array_sum(array_column($photos, 'bytes'));

                    continue;
                }

                $files = $this->download($photos, MediaCollection::ALBUM_GALLERY);

                if ($files === []) {
                    continue;
                }

                DB::transaction(function () use ($slug, $title, $category, $order, $files): void {
                    $album = Album::query()->create([
                        'slug' => $slug,
                        'title' => $title,
                        'category' => $category,
                        'status' => PublishStatus::Draft,
                        'sort_order' => $order,
                    ]);
                    $number = 0;

                    foreach ($files as $download) {
                        $this->store($album, $download, MediaCollection::ALBUM_GALLERY, $title, ++$number);
                    }

                    $this->ledger->add('album:'.$slug);
                });

                $this->report->add('album_baru');
                $this->report->add('foto_album', count($files));
                $this->report->bytes += array_sum(array_column(array_intersect_key($photos, $files), 'bytes'));
            } catch (WordpressException $exception) {
                $this->report->failure('Album "'.$title.'" ditunda', $exception);
            } finally {
                $this->cleanUp();
            }
        }
    }

    /**
     * Foto sebuah halaman, tanpa gambar hiasan tema.
     *
     * @return array<string, Pick> kunci = URL yang diunduh
     */
    private function pagePhotos(int $pageId): array
    {
        $page = $this->client->json('wp/v2/pages/'.$pageId, ['_fields' => 'id,content']);
        $photos = [];

        foreach ($this->html->images((string) data_get($page, 'content.rendered', '')) as $ref) {
            if (preg_match(self::DECORATIVE, basename((string) parse_url($ref['url'], PHP_URL_PATH))) === 1) {
                continue;
            }

            $pick = $this->choose($ref['id'], $ref['url']);

            if ($pick !== null) {
                $photos[$pick['url']] = $pick;
            }
        }

        return $photos;
    }

    // ----------------------------------------------------------------- Media

    /**
     * @return Pick|null
     */
    private function choose(?int $id, string $url): ?array
    {
        $item = $this->media->find($id, $url);

        if ($item === null) {
            if ($url !== '') {
                $this->report->note('Gambar di luar situs lama dilewati: '.$url);
            }

            return null;
        }

        $pick = $this->media->pick($item);

        if ($pick === null) {
            $this->report->note('Gambar dilewati (tipe atau ukuran di luar batas): '.($item['source_url'] ?? $url));

            return null;
        }

        $safe = $this->client->allowedUrl($pick['url']);

        if ($safe === null) {
            $this->report->note('Gambar di luar situs lama dilewati: '.$pick['url']);

            return null;
        }

        return ['url' => $safe, 'bytes' => $pick['bytes']];
    }

    /**
     * Unduh dan periksa isi berkas. Kegagalan permanen dicatat lalu dilewati;
     * kegagalan sementara dilempar agar entri ini diulang utuh nanti.
     *
     * @param  array<string, Pick>  $picks  kunci = URL
     * @return array<string, Download>
     */
    private function download(array $picks, string $collection): array
    {
        $files = [];

        foreach (array_keys($picks) as $url) {
            try {
                $path = $this->client->download($url, MediaValidator::MAX_BYTES);
                $this->temporary[] = $path;
                $file = new UploadedFile($path, 'wp-media.jpg', null, null, true);
                $files[$url] = ['file' => $file, 'info' => $this->validator->inspect($file, $collection)];
            } catch (WordpressException $exception) {
                if ($exception->transient) {
                    throw $exception;
                }

                $this->report->note('Gambar dilewati: '.$exception->getMessage());
            } catch (MediaException $exception) {
                $this->report->note('Gambar dilewati ('.$url.'): '.$exception->getMessage());
            }
        }

        return $files;
    }

    /**
     * @param  Post|Facility|Album  $model
     * @param  Download  $download
     */
    private function store(object $model, array $download, string $collection, string $name, int $number): ?Media
    {
        $suffix = ', foto '.$number;

        try {
            return $model->storeValidatedPhoto(
                $download['file'],
                $collection,
                $download['info'],
                mb_substr($name, 0, 150 - mb_strlen($suffix)).$suffix,
            );
        } catch (MediaException $exception) {
            $this->report->note('Gambar rusak dilewati: '.$exception->getMessage());

            return null;
        }
    }

    private function cleanUp(): void
    {
        foreach ($this->temporary as $path) {
            @unlink($path);
        }

        $this->temporary = [];
    }

    // -------------------------------------------------------------- Redirect

    /**
     * @param  list<array<mixed>>  $pages
     * @param  list<array<mixed>>  $categories
     */
    private function importRedirects(array $pages, array $categories): void
    {
        $domain = (string) config('tiara.domain');
        $facilities = array_values(array_map(
            static fn (mixed $slug): string => (string) $slug,
            Facility::query()->withoutGlobalScopes()->published()->pluck('slug')->all(),
        ));

        foreach ($pages as $page) {
            $link = (string) ($page['link'] ?? '');

            if (Redirect::normalizePath((string) parse_url($link, PHP_URL_PATH)) === '/') {
                continue;
            }

            $target = WordpressMap::target((string) ($page['slug'] ?? ''), $domain, $facilities);

            if ($target === null) {
                $this->report->unmatched[$link] = 'halaman tanpa padanan';

                continue;
            }

            $this->redirect($link, $target);
        }

        foreach ($categories as $category) {
            $unit = WordpressMap::unitForCategory((string) ($category['name'] ?? ''));
            $link = (string) ($category['link'] ?? '/category/'.($category['slug'] ?? '').'/');

            $this->redirect($link, $unit === null ? '/berita' : '/berita/unit/'.$unit);
        }

        $this->redirect('/feed/', '/berita');
    }

    /**
     * Redirect 301 dari alamat lama (BR-008). Baris yang sudah ada dibiarkan.
     */
    private function redirect(string $oldUrl, string $to): void
    {
        $host = (string) config('tiara.domain');
        $from = Redirect::normalizePath((string) parse_url($oldUrl, PHP_URL_PATH));

        // Alamat yang sama di situs baru dilayani rutenya sendiri.
        if ($from === '/' || $from === Redirect::normalizePath($to) && str_starts_with($to, '/')) {
            return;
        }

        if (mb_strlen($from) > 255) {
            $this->report->unmatched[$oldUrl] = 'alamat lebih dari 255 karakter';

            return;
        }

        if ($this->ledger->has('redirect:'.$host.$from)
            || Redirect::query()->where('from_host', $host)->where('from_path', $from)->exists()) {
            $this->report->add('redirect_sudah_ada');

            return;
        }

        if ($this->dryRun) {
            $this->report->add('redirect_baru');

            return;
        }

        try {
            Redirect::query()->create([
                'from_host' => $host,
                'from_path' => $from,
                'to_url' => $to,
                'status_code' => 301,
            ]);
            $this->ledger->add('redirect:'.$host.$from);
            $this->report->add('redirect_baru');
        } catch (ValidationException $exception) {
            $this->report->add('redirect_ditolak');
            $this->report->unmatched[$oldUrl] = $exception->getMessage();
        }
    }

    // ------------------------------------------------------------------ Teks

    /**
     * Teks polos tanpa data pribadi, dipotong rapi.
     */
    private function text(string $html, int $limit): string
    {
        $text = WordpressPersonalData::scrub($this->html->plainText($this->html->withoutPersonalData($html)));

        return mb_strlen($text) <= $limit ? $text : mb_substr($text, 0, $limit - 1).'…';
    }
}
