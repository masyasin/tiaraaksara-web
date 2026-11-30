<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\PreviewTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pratinjau revisi lewat token sekali-buat 30 menit (FR-023, SEC-026).
 *
 * Merender kerangka SPA situs (`view('site')`) yang sama dengan rute
 * publik lain — pengisian data pratinjau ("sesuai entitas", 05 §2) menyusul
 * bersama mekanisme pengambilan data situs publik Fase 2, yang belum
 * dibangun saat task ini ditulis. Bagian yang wajib benar sekarang: token
 * tervalidasi dan kedaluwarsa 30 menit, serta header `noindex`/tanpa cache.
 *
 * Token dibaca lewat `$request->route('token')`, bukan parameter method
 * biasa: pada rute `unit.preview`, Laravel mengikat parameter rute ke
 * argumen controller **berdasar posisi**, bukan nama — domain `{unit}`
 * akan lebih dulu mengisi argumen pertama yang bukan kelas, menggeser
 * token ke posisi yang salah.
 */
final class PreviewController
{
    public function __invoke(Request $request, PreviewTokenService $tokens): Response
    {
        $token = (string) $request->route('token');
        $revision = $tokens->resolve($token);

        if ($revision === null) {
            throw new NotFoundHttpException;
        }

        return response()
            ->view('site')
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'no-store, private');
    }
}
