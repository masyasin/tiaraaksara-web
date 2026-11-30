<?php

declare(strict_types=1);

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Redirect 301/302/410 (04 §5.2 `redirects`, BR-008).
 *
 * Model ini baru dipakai untuk mencatat redirect otomatis saat slug berita
 * terbit berubah (BR-011). Resolver permintaan (`HandleRedirects`) dan
 * validasi tujuan allowlist (SEC-012) menyusul di task redirect.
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
