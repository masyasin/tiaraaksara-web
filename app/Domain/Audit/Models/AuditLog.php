<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Catatan audit append-only (SEC-013, 09 §6). Tabel hanya punya `created_at`
 * (04 §5.1); perubahan dan penghapusan baris ditolak di level model.
 */
#[Fillable([
    'actor_id',
    'action',
    'entity_type',
    'entity_id',
    'unit_id',
    'before_data',
    'after_data',
    'request_id',
    'ip_hash',
    'user_agent',
])]
final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    protected static function booted(): void
    {
        self::updating(function (AuditLog $log): never {
            throw new LogicException("Audit log [{$log->getKey()}] bersifat append-only dan tidak dapat diubah.");
        });

        self::deleting(function (AuditLog $log): never {
            throw new LogicException("Audit log [{$log->getKey()}] bersifat append-only dan tidak dapat dihapus.");
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before_data' => 'array',
            'after_data' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
