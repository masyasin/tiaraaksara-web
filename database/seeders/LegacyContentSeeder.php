<?php

declare(strict_types=1);

namespace Database\Seeders;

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
use App\Domain\Content\Services\SubPageDataService;
use App\Domain\Content\Services\WordpressLedger;
use App\Domain\Content\Services\WordpressMap;
use App\Domain\Content\Services\WordpressSubmitter;
use App\Models\Unit;
use App\Models\User;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konten teks situs lama sebagai DRAF (rancangan portal §9). Dijalankan
 * sendiri, sesudah seeder portal:
 *
 *     php artisan db:seed --class=LegacyContentSeeder
 *
 * Sengaja tidak memakai `WithoutModelEvents` dan tidak dipanggil
 * `DatabaseSeeder`: slug, scope, sanitasi, dan versi cache bergantung pada
 * event model. Item yang sudah ada atau pernah ditanam tidak disentuh.
 */
final class LegacyContentSeeder extends Seeder
{
    private WordpressLedger $ledger;

    /** @var array<string, int> */
    private array $units = [];

    public function run(): void
    {
        $this->ledger = new WordpressLedger;
        $this->units = Unit::query()->pluck('id', 'slug')->map(static fn (mixed $id): int => (int) $id)->all();

        DB::transaction(function (): void {
            $this->staff();
            $this->achievements();
            $this->events();
            $this->downloads();
            $this->testimonials();
            $this->pages();
            $this->appUrl();
        });

        $submitter = WordpressSubmitter::resolve();
        $this->unitFields($submitter);
        $this->facilityDescriptions($submitter);
    }

    /** Aplikasi pendaftaran sekolah di Play Store, seperti yang ditautkan situs lama. */
    private function appUrl(): void
    {
        $this->once(
            'setting:'.SiteSetting::CONTACT_APP_URL,
            static fn (): bool => filled(SiteSetting::get(SiteSetting::CONTACT_APP_URL)),
            static fn () => SiteSetting::set(SiteSetting::CONTACT_APP_URL, 'https://play.google.com/store/apps/details?id=com.ziad.tiaraaksara'),
        );
    }

    /**
     * Fasilitas terbit tidak punya keadaan draf: uraiannya diajukan sebagai
     * revisi. Bila revisi foto dari impor masih menunggu, uraian digabungkan
     * ke situ; `SubmitRevision` menimpa revisi milik pengaju yang sama.
     */
    private function facilityDescriptions(?User $submitter): void
    {
        foreach (LegacyContentData::facilities() as $slug => $description) {
            $facility = Facility::query()->withoutGlobalScopes()->where('slug', $slug)->first();
            $entry = 'facility-description:'.$slug;

            if (! $facility instanceof Facility || $this->ledger->has($entry)) {
                continue;
            }

            if (filled($facility->getAttribute('description'))) {
                $this->ledger->add($entry);

                continue;
            }

            if ($facility->getAttribute('status') !== PublishStatus::Published) {
                $facility->setAttribute('description', $description);
                $facility->save();
                $this->ledger->add($entry);

                continue;
            }

            $waiting = ContentRevision::query()
                ->forEntity(Facility::revisionAlias(), (int) $facility->getKey())
                ->submitted();
            $photos = (clone $waiting)->where('note', WordpressMap::NOTE)->first();
            $author = $photos instanceof ContentRevision ? User::query()->find($photos->submitted_by) : $submitter;

            if (! $author instanceof User) {
                $this->command?->warn('Uraian fasilitas '.$slug.' dilewati: belum ada akun pengaju.');

                continue;
            }

            // Revisi milik admin sendiri tidak ditimpa; revisi impor yang sudah
            // basi dibiarkan agar peninjau tetap melihat konfliknya.
            $own = ! $photos instanceof ContentRevision && (clone $waiting)->where('submitted_by', $author->getKey())->exists();
            $stale = $photos instanceof ContentRevision
                && $photos->base_lock_version !== (int) $facility->getAttribute('lock_version');

            if ($own || $stale) {
                $this->command?->warn('Uraian fasilitas '.$slug.' dilewati: ada revisi lain yang menunggu.');

                continue;
            }

            $snapshot = $photos instanceof ContentRevision ? $photos->snapshotData() : [
                'attributes' => [],
                'pivots' => [],
                'media' => $facility->buildRevisionSnapshot()['media'],
            ];
            $snapshot['attributes'] = [...(array) ($snapshot['attributes'] ?? []), 'description' => $description];

            app(SubmitRevision::class)->handle($facility, $author, RevisionAction::Update, WordpressMap::NOTE, $snapshot);
            $this->ledger->add($entry);
        }
    }

    /**
     * Buat satu item kecuali sudah pernah ditanam atau sudah ada.
     *
     * @param  Closure(): bool  $exists
     * @param  Closure(): mixed  $create
     */
    private function once(string $entry, Closure $exists, Closure $create): void
    {
        if ($this->ledger->has($entry)) {
            return;
        }

        if (! $exists()) {
            $create();
        }

        $this->ledger->add($entry);
    }

    /** Nama tanpa gelar dan sapaan, untuk mencocokkan orang yang sama. */
    private function person(string $name): string
    {
        $name = mb_strtolower(explode(',', $name)[0]);
        $name = (string) preg_replace('/^(?:h\.|hj\.|hajah|dra\.|drs\.|abah|ust\.)\s+/u', '', $name);

        return (string) preg_replace('/[^a-z]+/', '', $name);
    }

    private function staff(): void
    {
        $existing = array_fill_keys(
            Staff::query()->withoutGlobalScopes()->pluck('name')
                ->map(fn (mixed $name): string => $this->person((string) $name))
                ->all(),
            true,
        );

        foreach (LegacyContentData::staff() as $order => [$name, $position, $units, $leader]) {
            $key = $this->person($name);

            $this->once('staff:'.$key, static fn (): bool => isset($existing[$key]), function () use ($name, $position, $units, $leader, $order): void {
                $staff = Staff::query()->create([
                    'name' => $name,
                    'position' => $position,
                    'is_leader' => $leader,
                    'status' => PublishStatus::Draft,
                    'sort_order' => $order + 1,
                ]);
                $staff->units()->sync(array_values(array_intersect_key($this->units, array_flip($units))));
            });
        }
    }

    private function achievements(): void
    {
        foreach (LegacyContentData::achievements() as $order => [$unit, $title, $description, $level, $year]) {
            $this->once(
                'achievement:'.$title,
                static fn (): bool => Achievement::query()->withoutGlobalScopes()->where('title', $title)->exists(),
                fn () => Achievement::query()->create([
                    'unit_id' => $this->units[$unit] ?? null,
                    'title' => $title,
                    'description' => $description,
                    'level' => $level,
                    'year' => $year,
                    'status' => PublishStatus::Draft,
                    'sort_order' => $order + 1,
                ]),
            );
        }
    }

    private function events(): void
    {
        foreach (LegacyContentData::events() as $order => [$date, $title, $description]) {
            $this->once(
                'event:'.$date,
                static fn (): bool => Event::query()->withoutGlobalScopes()->whereDate('starts_on', $date)->exists(),
                static fn () => Event::query()->create([
                    'title' => $title,
                    'description' => $description,
                    'starts_on' => $date,
                    'location' => 'Sekolah Islam Tiara Aksara',
                    'status' => PublishStatus::Draft,
                    'sort_order' => $order + 1,
                ]),
            );
        }
    }

    private function downloads(): void
    {
        foreach (LegacyContentData::downloads() as $order => [$unit, $title, $url]) {
            $this->once(
                'download:'.$url,
                static fn (): bool => Download::query()->withoutGlobalScopes()->where('url', $url)->exists(),
                fn () => Download::query()->create([
                    'unit_id' => $this->units[$unit] ?? null,
                    'title' => $title,
                    'period_label' => '2027/2028',
                    'url' => $url,
                    'status' => PublishStatus::Draft,
                    'sort_order' => $order + 1,
                ]),
            );
        }
    }

    /**
     * BR-004: draf tanpa izin, dan nama anak tidak disimpan sama sekali.
     */
    private function testimonials(): void
    {
        foreach (LegacyContentData::testimonials() as $order => [$name, $role, $summary, $unit]) {
            $this->once(
                'testimonial:'.$summary,
                static fn (): bool => Testimonial::query()->withoutGlobalScopes()->where('summary', $summary)->exists(),
                function () use ($name, $role, $summary, $unit, $order): void {
                    $testimonial = Testimonial::query()->create([
                        'person_name' => $name,
                        'person_role' => $role,
                        'summary' => $summary,
                        'consent_on_file' => false,
                        'status' => PublishStatus::Draft,
                        'sort_order' => 100 + $order,
                    ]);
                    $testimonial->units()->sync(isset($this->units[$unit]) ? [$this->units[$unit]] : []);
                },
            );
        }
    }

    private function pages(): void
    {
        foreach (LegacyContentData::pages() as $slug => [$title, $lead, $body]) {
            $this->once(
                'page:'.$slug,
                static fn (): bool => Page::query()->withoutGlobalScopes()->where('slug', $slug)->exists(),
                static function () use ($slug, $title, $lead, $body): void {
                    $page = new Page([
                        'slug' => $slug,
                        'title' => $title,
                        'lead' => $lead,
                        'body_html' => $body,
                        'status' => PublishStatus::Draft,
                    ]);
                    $page->forceFill(['is_system' => isset(SubPageDataService::SYSTEM_PAGES[$slug])])->save();
                },
            );
        }
    }

    /**
     * Unit tidak punya keadaan draf: isian kosong diajukan sebagai revisi
     * sehingga situs tidak berubah sebelum disetujui.
     */
    private function unitFields(?User $submitter): void
    {
        if (! $submitter instanceof User) {
            $this->command?->warn('Profil unit dilewati: belum ada Super Admin sebagai pengaju. Ulangi sesudah akun dibuat.');

            return;
        }

        foreach (LegacyContentData::units() as $slug => $fields) {
            $unit = Unit::query()->where('slug', $slug)->first();

            if (! $unit instanceof Unit || $this->ledger->has('unit:'.$slug)) {
                continue;
            }

            $pending = ContentRevision::query()
                ->forEntity(Unit::revisionAlias(), (int) $unit->getKey())
                ->where(static fn ($query) => $query
                    ->where('note', WordpressMap::NOTE)
                    ->orWhere(static fn ($own) => $own->submitted()->where('submitted_by', $submitter->getKey())));

            if ($pending->exists()) {
                $this->command?->warn('Profil unit '.$slug.' dilewati: sudah ada revisi.');

                continue;
            }

            $attributes = [];

            foreach ($fields as $field => $value) {
                if (in_array($unit->getAttribute($field), [null, '', []], true)) {
                    $attributes[$field] = is_array($value)
                        ? (string) json_encode($value, JSON_UNESCAPED_UNICODE)
                        : $value;
                }
            }

            if ($attributes !== []) {
                app(SubmitRevision::class)->handle(
                    $unit,
                    $submitter,
                    RevisionAction::Update,
                    WordpressMap::NOTE,
                    ['attributes' => $attributes, 'pivots' => [], 'media' => $unit->buildRevisionSnapshot()['media']],
                );
            }

            $this->ledger->add('unit:'.$slug);
        }
    }
}
