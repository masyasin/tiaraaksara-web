<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Access\Scopes\UnitScope;
use App\Domain\Content\Enums\AnnouncementState;
use App\Domain\Content\Enums\AnnouncementType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\ResponsiveImageData;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Models\ContentBlock;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Popup dan teks berjalan situs publik (08 §6).
 *
 * Situs menampilkan satu popup: yang tanggal mulainya paling baru. Halaman
 * di-cache 24 jam (BR-010), jadi server mengirim semua yang belum lewat sudah
 * terurut, dan peramban memilih yang pertama berlaku hari itu.
 */
final class Announcements
{
    private const ALWAYS = '9999-12-31';

    /**
     * @param  string|null  $unit  slug host unit; `null` = portal
     * @return list<array{title: string, text: string, link: array{label: string, href: string}|null, image: array{src: string, srcset: string, width: int, height: int, alt: string, lqip: string|null}|null, startsOn: string, endsOn: string, version: string}>
     */
    public function popups(?string $unit): array
    {
        return array_values($this->newestFirst($this->onSite(AnnouncementType::Popup, $unit)->with('media')->get())
            ->map(function (Announcement $item): array {
                $href = $this->link($item->link_url);
                $label = (string) $item->link_label;
                $popup = [
                    'title' => $item->title,
                    'text' => (string) $item->body,
                    'link' => $href !== '' && $label !== '' ? ['label' => $label, 'href' => $href] : null,
                    'image' => ResponsiveImageData::from(
                        $item->getFirstMedia(MediaCollection::POPUP_IMAGE),
                        $item->widthsFor(MediaCollection::POPUP_IMAGE),
                    ),
                    'startsOn' => (string) $item->starts_on?->toDateString(),
                    'endsOn' => (string) $item->ends_on?->toDateString(),
                ];

                // Penanda "sudah dilihat" di peramban: isi yang berubah tampil lagi.
                return [...$popup, 'version' => substr(hash('sha256', (string) json_encode($popup)), 0, 12)];
            })
            ->all());
    }

    /**
     * @return list<array{text: string, href: string, startsOn: string, endsOn: string}>
     */
    public function ticker(?string $unit): array
    {
        return array_values($this->onSite(AnnouncementType::Ticker, $unit)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Announcement $item): array => [
                'text' => $item->title,
                'href' => $this->link($item->link_url),
                'startsOn' => (string) $item->starts_on?->toDateString(),
                'endsOn' => (string) $item->ends_on?->toDateString(),
            ])
            ->all());
    }

    public function state(Announcement $item): AnnouncementState
    {
        $today = $this->today();

        return match (true) {
            $item->status !== PublishStatus::Published => AnnouncementState::Draft,
            ! $item->is_active => AnnouncementState::Inactive,
            $item->ends_on !== null && $item->ends_on->toDateString() < $today => AnnouncementState::Ended,
            $item->starts_on !== null && $item->starts_on->toDateString() > $today => AnnouncementState::Scheduled,
            $item->type === AnnouncementType::Popup && $this->covered($item) => AnnouncementState::Covered,
            default => AnnouncementState::Live,
        };
    }

    /**
     * Popup terbit dan aktif lain yang tampil di situs dan waktu yang sama
     * dengan `$popup` (boleh belum tersimpan).
     *
     * @return Collection<int, Announcement>
     */
    public function overlapping(Announcement $popup): Collection
    {
        $today = $this->today();
        $from = max((string) $popup->starts_on?->toDateString(), $today);
        $until = $popup->ends_on?->toDateString() ?? self::ALWAYS;

        return $this->newestFirst($this->running(AnnouncementType::Popup)
            ->when($popup->exists, static fn (Builder $query) => $query->whereKeyNot($popup->getKey()))
            ->when($popup->unit_id !== null, static fn (Builder $query) => $query->where(
                static fn (Builder $inner) => $inner->whereNull('unit_id')->orWhere('unit_id', $popup->unit_id),
            ))
            ->with('unit')
            ->get())
            ->filter(static fn (Announcement $other): bool => max($from, (string) $other->starts_on?->toDateString())
                <= min($until, $other->ends_on?->toDateString() ?? self::ALWAYS))
            ->values();
    }

    /** Popup mana yang dipilih situs bila keduanya berlaku. */
    public function beats(Announcement $first, Announcement $second): bool
    {
        return $this->rank($first) > $this->rank($second);
    }

    /**
     * Situs yang hari ini punya dua popup atau lebih. Situs dengan susunan yang
     * sama digabung.
     *
     * @return list<array{shown: string, hidden: list<string>, sites: list<string>}>
     */
    public function clashesToday(User $user): array
    {
        $today = $this->today();
        $live = $this->newestFirst($this->running(AnnouncementType::Popup)->get())
            ->filter(static fn (Announcement $item): bool => $item->starts_on === null || $item->starts_on->toDateString() <= $today);

        $sites = $user->all_units ? [['Portal', null]] : [];

        $units = Unit::query()->where('is_active', true)->orderBy('sort_order');

        if (! $user->all_units) {
            $units->whereKey($user->scopeUnitIds());
        }

        foreach ($units->get() as $unit) {
            $sites[] = [(string) $unit->short_name, (int) $unit->getKey()];
        }

        $clashes = [];

        foreach ($sites as [$name, $unitId]) {
            $visible = $live->filter(static fn (Announcement $item): bool => $item->unit_id === null || $item->unit_id === $unitId)->values();

            if ($visible->count() < 2) {
                continue;
            }

            $key = $visible->map(static fn (Announcement $item): string => (string) $item->id)->implode('-');
            $clashes[$key] ??= [
                'shown' => (string) $visible->first()?->title,
                'hidden' => array_values($visible->skip(1)->map(static fn (Announcement $item): string => $item->title)->all()),
                'sites' => [],
            ];
            $clashes[$key]['sites'][] = $name;
        }

        return array_values($clashes);
    }

    /** Kalah oleh popup lain di setiap situs tempat popup ini muncul. */
    private function covered(Announcement $popup): bool
    {
        $today = $this->today();

        // Popup semua situs hanya bisa kalah total oleh sesamanya (portal hanya
        // menampilkan itu); popup unit bisa kalah oleh keduanya.
        return $this->running(AnnouncementType::Popup)
            ->whereKeyNot($popup->getKey())
            ->where(static fn (Builder $query) => $query->whereNull('unit_id')
                ->when($popup->unit_id !== null, static fn (Builder $inner) => $inner->orWhere('unit_id', $popup->unit_id)))
            ->get()
            ->contains(fn (Announcement $other): bool => ($other->starts_on === null || $other->starts_on->toDateString() <= $today)
                && $this->beats($other, $popup));
    }

    /**
     * Terbit, aktif, dan belum lewat. Tanpa `UnitScope`: yang dibaca adalah isi
     * publik, sama siapa pun yang sedang membuka.
     *
     * @return Builder<Announcement>
     */
    private function running(AnnouncementType $type): Builder
    {
        $today = $this->today();

        return Announcement::query()
            ->withoutGlobalScope(UnitScope::class)
            ->where('type', $type->value)
            ->where('status', PublishStatus::Published->value)
            ->where('is_active', true)
            ->where(static fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    /**
     * @return Builder<Announcement>
     */
    private function onSite(AnnouncementType $type, ?string $unit): Builder
    {
        return $this->running($type)->where(static fn (Builder $query) => $query->whereNull('unit_id')
            ->when($unit !== null, static fn (Builder $inner) => $inner->orWhereHas(
                'unit',
                static fn (Builder $units) => $units->where('slug', $unit),
            )));
    }

    /**
     * @param  Collection<int, Announcement>  $items
     * @return Collection<int, Announcement>
     */
    private function newestFirst(Collection $items): Collection
    {
        return $items->sort(fn (Announcement $a, Announcement $b): int => $this->rank($b) <=> $this->rank($a))->values();
    }

    /**
     * Tanggal mulai (tanpa tanggal: tanggal dibuat), lalu yang paling akhir
     * dibuat. Popup yang belum tersimpan dianggap paling akhir.
     *
     * @return array{string, int}
     */
    private function rank(Announcement $item): array
    {
        return [
            $item->starts_on?->toDateString()
                ?? $item->created_at?->setTimezone('Asia/Jakarta')->toDateString()
                ?? $this->today(),
            $item->exists ? (int) $item->getKey() : PHP_INT_MAX,
        ];
    }

    private function link(?string $url): string
    {
        return $url !== null && $url !== '' && ContentBlock::isAllowedLink($url) ? $url : '';
    }

    private function today(): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->toDateString();
    }
}
