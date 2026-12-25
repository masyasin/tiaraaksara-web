<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use App\Domain\Content\Concerns\BumpsPageCacheOnSave;
use App\Domain\Content\Services\RedirectDestinationValidator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Redirect 301/302/410 (04 §5.2 `redirects`, BR-008).
 *
 * `from_path` selalu dinormalkan dan `to_url` selalu divalidasi
 * (`RedirectDestinationValidator`) di `saving`, sehingga invarian BR-008
 * berlaku di setiap jalur tulis — form `RedirectResource`, pencatatan
 * otomatis slug berita (T-018), dan impor WordPress (T-026) — bukan hanya
 * validasi form.
 */
#[Fillable([
    'from_host',
    'from_path',
    'to_url',
    'status_code',
    'created_by',
])]
final class Redirect extends Model
{
    use BumpsPageCacheOnSave;

    /**
     * BR-008: huruf kecil, diawali dan diakhiri `/`, tanpa query & fragmen.
     */
    public static function normalizePath(string $path): string
    {
        $path = explode('#', $path, 2)[0];
        $path = explode('?', $path, 2)[0];
        $path = trim(mb_strtolower($path), '/');

        return $path === '' ? '/' : '/'.$path.'/';
    }

    protected static function booted(): void
    {
        self::saving(function (Redirect $redirect): void {
            $redirect->setAttribute('from_path', self::normalizePath((string) $redirect->getAttribute('from_path')));

            $error = app(RedirectDestinationValidator::class)->validate(
                (string) $redirect->getAttribute('from_host'),
                (string) $redirect->getAttribute('to_url'),
            );

            if ($error !== null) {
                throw ValidationException::withMessages(['data.to_url' => $error]);
            }

            if ($redirect->exists && ! $redirect->isDirty(['from_host', 'from_path', 'to_url'])) {
                return;
            }

            $error = app(RedirectDestinationValidator::class)->validateSource(
                (string) $redirect->getAttribute('from_host'),
                (string) $redirect->getAttribute('from_path'),
                (string) $redirect->getAttribute('to_url'),
                $redirect->exists ? (int) $redirect->getKey() : null,
            );

            if ($error !== null) {
                throw ValidationException::withMessages(['data.from_path' => $error]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
