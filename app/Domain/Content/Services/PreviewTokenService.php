<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\ContentRevision;
use Illuminate\Support\Facades\Cache;

/**
 * Token pratinjau revisi (FR-023, SEC-026, BR-008 §7.3).
 *
 * Token acak 32 byte dikirim ke pengguna; hanya **hash**-nya yang disimpan
 * di cache selama `tiara.preview.ttl_minutes` (default 30 menit). Token
 * mentah tidak pernah tersimpan, sehingga kebocoran isi cache tidak langsung
 * memberi akses pratinjau.
 */
final class PreviewTokenService
{
    public function issue(ContentRevision $revision): string
    {
        $token = bin2hex(random_bytes(32));

        Cache::put(
            $this->key($token),
            $revision->getKey(),
            now()->addMinutes((int) config('tiara.preview.ttl_minutes')),
        );

        return $token;
    }

    public function resolve(string $token): ?ContentRevision
    {
        $id = Cache::get($this->key($token));

        if (! is_int($id)) {
            return null;
        }

        return ContentRevision::query()->withoutGlobalScopes()->find($id);
    }

    private function key(string $token): string
    {
        return 'preview:'.hash('sha256', $token);
    }
}
