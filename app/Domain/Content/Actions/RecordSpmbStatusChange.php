<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Audit\Services\Audit;
use App\Models\Unit;

/**
 * Audit perubahan status SPMB satu unit (09 §6: `spmb.updated` dengan nilai
 * sebelum dan sesudah), dipakai semua jalur tulis: Pengaturan SPMB, halaman
 * unit, persetujuan revisi, dan rollback.
 */
final class RecordSpmbStatusChange
{
    private const array FIELDS = ['spmb_status', 'spmb_period_label', 'spmb_url'];

    public function __construct(private readonly Audit $audit) {}

    /**
     * Nilai yang diaudit; ambil **sebelum** perubahan disimpan.
     *
     * @return array<string, mixed>
     */
    public static function snapshot(Unit $unit): array
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $values[$field] = $unit->getAttribute($field);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $before
     */
    public function handle(Unit $unit, array $before, ?int $actorId): void
    {
        $after = self::snapshot($unit);
        $changed = [];

        foreach ($after as $field => $value) {
            if (($before[$field] ?? null) !== $value) {
                $changed[$field] = $value;
            }
        }

        if ($changed === []) {
            return;
        }

        $this->audit->record(
            'spmb.updated',
            actorId: $actorId,
            entityType: 'unit',
            entityId: (int) $unit->getKey(),
            unitId: (int) $unit->getKey(),
            before: array_intersect_key($before, $changed),
            after: $changed,
        );
    }
}
