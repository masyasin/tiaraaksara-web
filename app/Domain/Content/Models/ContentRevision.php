<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Revisi konten (04 §5.2, ADR-005). Tabel konten selalu berisi versi terbit;
 * perubahan yang belum disetujui disimpan di sini sebagai snapshot JSON.
 *
 * Relasi `revisable` bersifat polimorfik dengan nama pendek
 * (`faq`, `post`, `content_block`, ...) sesuai komentar DDL `revisable_type`.
 *
 * @property RevisionStatus $status
 * @property RevisionAction $action
 * @property array<string, mixed> $snapshot
 * @property int|null $base_lock_version
 * @property int|null $unit_id
 * @property int|null $revisable_id
 * @property string $revisable_type
 * @property int|null $submitted_by
 * @property int|null $reviewed_by
 * @property string|null $review_note
 * @property string|null $note
 */
#[Fillable([
    'revisable_type',
    'revisable_id',
    'unit_id',
    'action',
    'status',
    'base_lock_version',
    'snapshot',
    'note',
    'review_note',
    'submitted_by',
    'reviewed_by',
    'reviewed_at',
])]
final class ContentRevision extends Model
{
    /**
     * Peta alias morph → kelas model konten (04 §5.2 komentar `revisable_type`).
     *
     * @var array<string, class-string<Model>>
     */
    public const MORPH_MAP = [
        'unit' => Unit::class,
        'unit_program' => UnitProgram::class,
        'content_block' => ContentBlock::class,
        'faq' => Faq::class,
        'facility' => Facility::class,
        'testimonial' => Testimonial::class,
        'post' => Post::class,
        'page' => Page::class,
        'album' => Album::class,
        'staff' => Staff::class,
        'achievement' => Achievement::class,
        'event' => Event::class,
        'download' => Download::class,
        'announcement' => Announcement::class,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Entitas yang direvisi. `null` untuk usulan item baru yang belum dibuat.
     *
     * @return MorphTo<Model, $this>
     */
    public function revisable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<ContentRevision>  $query
     */
    public function scopeSubmitted(Builder $query): void
    {
        $query->where('status', RevisionStatus::Submitted->value);
    }

    /**
     * Revisi untuk entitas tertentu (04 §7 langkah 2).
     *
     * @param  Builder<ContentRevision>  $query
     */
    public function scopeForEntity(Builder $query, string $type, int $id): void
    {
        $query->where('revisable_type', $type)->where('revisable_id', $id);
    }

    /**
     * Snapshot hasil decode JSON. Cast `array` menjamin bentuknya benar.
     *
     * @return array<string, mixed>
     */
    public function snapshotData(): array
    {
        $snapshot = $this->getAttribute('snapshot');

        return is_array($snapshot) ? $snapshot : [];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => RevisionAction::class,
            'status' => RevisionStatus::class,
            'snapshot' => 'array',
            'base_lock_version' => 'integer',
            'revisable_id' => 'integer',
            'unit_id' => 'integer',
            'submitted_by' => 'integer',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
