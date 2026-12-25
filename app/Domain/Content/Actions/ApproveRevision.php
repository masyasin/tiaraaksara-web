<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Access\Scopes\FoundationScope;
use App\Domain\Access\Scopes\MultiUnitScope;
use App\Domain\Access\Scopes\UnitScope;
use App\Domain\Access\Support\RevisionScopeGuard;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Contracts\RevisionableModel;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Notifications\RevisionApproved;
use App\Domain\Content\Notifications\RevisionConflict;
use App\Domain\Content\Notifications\RevisionSuperseded;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Menyetujui revisi dan menerapkannya ke tabel konten (04 §7, BR-003, BR-006).
 *
 * Urutan transaksi mengikuti 04 §7 secara harfiah:
 *  1. kunci baris revisi `submitted` (FOR UPDATE),
 *  2. kunci baris konten dan bandingkan `lock_version` dengan
 *     `base_lock_version` → konflik membatalkan **tanpa** mengubah data,
 *  3. terapkan snapshot + naikkan `lock_version`,
 *  4. tandai revisi `approved`, revisi `submitted` lain → `superseded`,
 *  5. tulis audit.
 *
 * Four-eyes (BR-003, `content.four_eyes`): bila aktif, peninjau wajib berbeda
 * dari pengaju **dan** dari pengubah terakhir konten.
 */
final class ApproveRevision
{
    public function __construct(
        private readonly Audit $audit,
        private readonly ApplyRevisionSnapshot $apply,
    ) {}

    public function handle(ContentRevision $revision, User $reviewer): ContentRevision
    {
        return DB::transaction(function () use ($revision, $reviewer): ContentRevision {
            /** @var ContentRevision|null $locked */
            $locked = ContentRevision::query()
                ->withoutGlobalScopes()
                ->whereKey($revision->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked instanceof ContentRevision) {
                throw RevisionException::alreadyReviewed('tidak ditemukan');
            }

            if ($locked->status !== RevisionStatus::Submitted) {
                throw RevisionException::alreadyReviewed($locked->status->value);
            }

            $modelClass = ContentRevision::MORPH_MAP[$locked->revisable_type] ?? null;

            if (! is_string($modelClass)) {
                throw RevisionException::alreadyReviewed('entitas tidak ditemukan');
            }

            // Kunci baris konten agar dua penetapan tidak berlomba (04 §7).
            // Scope akses dilepas agar pemeriksaan unit di bawah melihat baris
            // sebenarnya; baris terhapus lunak tetap tidak ikut.
            /** @var Model|null $current */
            $current = $modelClass::query()
                ->withoutGlobalScopes([UnitScope::class, MultiUnitScope::class, FoundationScope::class])
                ->whereKey($locked->revisable_id)
                ->lockForUpdate()
                ->first();

            if (! $current instanceof Model || ! $current instanceof RevisionableModel) {
                throw RevisionException::alreadyReviewed('entitas tidak ditemukan');
            }

            if (! RevisionScopeGuard::allows($reviewer, $locked, $current)) {
                throw RevisionException::outOfScope();
            }

            if ($this->hasConflict($locked, $current, $reviewer)) {
                // BR-006: tidak ada perubahan data; revisi tetap `submitted`.
                RevisionConflict::send($locked, $reviewer);

                throw RevisionException::conflict();
            }

            $this->apply->handle($current, $locked->snapshotData(), (int) $reviewer->getKey());

            $now = now();
            $locked->forceFill([
                'status' => RevisionStatus::Approved,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => $now,
            ])->save();

            $this->supersedeOthers($locked, $now);

            $this->audit->record(
                'content.approved',
                actorId: (int) $reviewer->getKey(),
                entityType: $locked->revisable_type,
                entityId: $locked->revisable_id,
                unitId: $locked->unit_id,
                after: [
                    'revision_id' => $locked->getKey(),
                    'lock_version' => $current->getAttribute('lock_version'),
                ],
            );

            RevisionApproved::send($locked);

            return $locked;
        });
    }

    /**
     * BR-006 + four-eyes (BR-003).
     */
    private function hasConflict(ContentRevision $revision, Model $current, User $reviewer): bool
    {
        if ($current->hasAttribute('lock_version') && $revision->base_lock_version !== null) {
            if ((int) $current->getAttribute('lock_version') !== $revision->base_lock_version) {
                return true;
            }
        }

        if (! SiteSetting::fourEyesEnabled()) {
            return false;
        }

        $reviewerId = (int) $reviewer->getKey();

        if ((int) $revision->submitted_by === $reviewerId) {
            throw RevisionException::fourEyes();
        }

        $lastEditor = $current->getAttribute('updated_by');

        return $lastEditor !== null && (int) $lastEditor === $reviewerId;
    }

    /**
     * Revisi `submitted` lain untuk entitas sama menjadi `superseded` (06 §6).
     */
    private function supersedeOthers(ContentRevision $approved, \DateTimeInterface $now): void
    {
        $others = ContentRevision::query()
            ->withoutGlobalScopes()
            ->where('revisable_type', $approved->revisable_type)
            ->where('revisable_id', $approved->revisable_id)
            ->where('status', RevisionStatus::Submitted->value)
            ->whereKeyNot($approved->getKey())
            ->get();

        foreach ($others as $other) {
            $other->forceFill([
                'status' => RevisionStatus::Superseded,
                'reviewed_by' => $approved->reviewed_by,
                'reviewed_at' => $now,
            ])->save();

            RevisionSuperseded::send($other);
        }
    }
}
