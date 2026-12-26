<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\PreviewTokenService;
use App\Domain\Content\Services\SubPageDataService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pratinjau revisi lewat token sekali-buat 30 menit (FR-023, SEC-026).
 *
 * Merender kerangka SPA situs dengan data seandainya revisi disetujui
 * (`SubPageDataService::preview()`), tanpa cache dan `noindex`.
 */
final class PreviewController
{
    public function __invoke(Request $request, PreviewTokenService $tokens, SubPageDataService $subPages): Response
    {
        $token = (string) $request->route('token');
        $revision = $tokens->resolve($token);

        if ($revision === null) {
            throw new NotFoundHttpException;
        }

        return response()
            ->view('site', ['pageData' => $subPages->preview($revision)])
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'no-store, private');
    }
}
