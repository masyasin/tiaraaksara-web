<?php

declare(strict_types=1);

namespace App\Domain\Content\Contracts;

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Models\ContentRevision;

/**
 * Kontrak model konten yang memakai mesin revisi (ADR-005, BR-003).
 *
 * Larastan tidak me-resolve metode trait lewat anotasi `Model&Revisionable`,
 * sehingga kontrak ini dipakai sebagai tipe parameter Action. Implementasi
 * tetap satu tempat: trait `Revisionable`.
 */
interface RevisionableModel
{
    /**
     * Alias morph pendek sesuai 04 §5.2 (`faq`, `post`, ...).
     */
    public static function revisionAlias(): string;

    /**
     * Unit pemilik konten; `null` = konten yayasan.
     */
    public function revisionUnitId(): ?int;

    /**
     * @return array<string, mixed>
     */
    public function buildRevisionSnapshot(): array;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, list<int>>  $pivotIds
     * @return array<string, mixed>
     */
    public function buildSubmissionSnapshot(array $attributes, array $pivotIds = []): array;

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function applyRevisionSnapshot(array $snapshot): void;

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function syncRevisionRelations(array $snapshot): void;

    public function submitRevision(
        int $submittedBy,
        RevisionAction $action = RevisionAction::Update,
        ?string $note = null,
    ): ContentRevision;
}
