<?php

declare(strict_types=1);

use App\Domain\Content\Concerns\Revisionable;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Faq;
use Illuminate\Database\Eloquent\Model;

/**
 * Uji unit bentuk snapshot (04 §7, ADR-005) — tanpa database.
 *
 * @param  array<string, mixed>  $attributes
 */
function snapshotFaq(array $attributes = []): Faq
{
    $faq = new Faq;
    $faq->forceFill([
        'id' => 7,
        'unit_id' => 3,
        'question' => 'Jam belajar SDIT?',
        'answer' => 'Pukul 07.00 sampai 14.00.',
        'status' => PublishStatus::Published,
        'sort_order' => 5,
        'lock_version' => 4,
        'created_by' => 11,
        'updated_by' => 12,
        'created_at' => now()->subDay(),
        'updated_at' => now(),
        ...$attributes,
    ]);

    return $faq;
}

it('memakai alias morph pendek sesuai 04 §5.2', function (): void {
    expect(Faq::revisionAlias())->toBe('faq');
});

it('menyertakan atribut isi dan membuang kolom teknis', function (): void {
    $snapshot = snapshotFaq()->buildRevisionSnapshot();
    $attributes = $snapshot['attributes'];

    expect($attributes)->toHaveKeys(['unit_id', 'question', 'answer', 'status'])
        ->and($attributes)->not->toHaveKeys([
            'id',
            'lock_version',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ]);
});

it('memuat kunci pivots dan media walau kosong', function (): void {
    $snapshot = snapshotFaq()->buildRevisionSnapshot();

    expect($snapshot)->toHaveKeys(['attributes', 'pivots', 'media'])
        ->and($snapshot['pivots'])->toBe([])
        ->and($snapshot['media'])->toBe([]);
});

it('menaikkan lock_version saat snapshot diterapkan', function (): void {
    $faq = snapshotFaq(['lock_version' => 4]);

    $faq->applyRevisionSnapshot([
        'attributes' => ['answer' => 'Pukul 07.00 sampai 15.00.'],
        'pivots' => [],
        'media' => [],
    ]);

    expect($faq->answer)->toBe('Pukul 07.00 sampai 15.00.')
        ->and($faq->lock_version)->toBe(5);
});

it('mengabaikan snapshot tanpa kunci attributes', function (): void {
    $faq = snapshotFaq(['lock_version' => 2]);

    $faq->applyRevisionSnapshot([]);

    expect($faq->question)->toBe('Jam belajar SDIT?')
        ->and($faq->lock_version)->toBe(3);
});

it('menolak menerapkan snapshot ke model tanpa kolom lock_version', function (): void {
    $model = new class extends Model
    {
        use Revisionable;

        protected $guarded = [];

        public static function revisionAlias(): string
        {
            return 'unit_program';
        }
    };

    $model->forceFill(['title' => 'Lama']);

    $model->applyRevisionSnapshot(['attributes' => ['title' => 'Baru']]);

    // `unit_programs` tidak punya lock_version (04 §5.2): tidak boleh error.
    expect($model->getAttribute('title'))->toBe('Baru')
        ->and($model->getAttributes())->not->toHaveKey('lock_version');
});
