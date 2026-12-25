<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\Redirect;
use App\Domain\Content\Services\RedirectDestinationValidator;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat redirect 301 saat slug konten terbit diganti (BR-011) pada berita,
 * halaman, album, dan fasilitas, mengikuti aturan BR-008:
 *
 *  - rantai ditolak: redirect lama yang menuju alamat sebelumnya diarahkan
 *    langsung ke alamat terbaru;
 *  - siklus dicegah: bila slug dikembalikan ke slug yang pernah dialihkan,
 *    redirect dari slug itu dihapus.
 *
 * Alamat-alamat itu dilayani host portal (05 §2), sehingga redirect dicatat
 * untuk host apex `tiara.domain`.
 */
final class RecordSlugChange
{
    public function __construct(private readonly RedirectDestinationValidator $validator) {}

    /**
     * @param  string  $prefix  awalan path berakhiran `/`, mis. `/berita/`
     */
    public function handle(string $prefix, string $oldSlug, string $newSlug): void
    {
        if ($oldSlug === $newSlug) {
            return;
        }

        $host = (string) config('tiara.domain');
        $oldPath = Redirect::normalizePath($prefix.$oldSlug);
        $newPath = Redirect::normalizePath($prefix.$newSlug);
        $newTarget = $prefix.$newSlug;

        DB::transaction(function () use ($host, $prefix, $oldSlug, $oldPath, $newPath, $newTarget): void {
            Redirect::query()
                ->where('from_host', $host)
                ->where('from_path', $newPath)
                ->delete();

            $pointing = Redirect::query()
                ->where('to_url', 'like', '%'.$prefix.$oldSlug.'%')
                ->get()
                ->filter(fn (Redirect $redirect): bool => $this->validator->pointsTo($redirect, $host, $oldPath));

            Redirect::query()
                ->whereKey($pointing->modelKeys())
                ->update(['to_url' => $newTarget]);

            Redirect::query()->updateOrCreate(
                ['from_host' => $host, 'from_path' => $oldPath],
                ['to_url' => $newTarget, 'status_code' => 301, 'created_by' => auth()->id()],
            );
        });
    }
}
