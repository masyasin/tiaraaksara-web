<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\MetaBuilder;
use App\Domain\Content\Services\PageDataService;
use Illuminate\View\View;

/**
 * Halaman portal yayasan (apex domain, 03 §5). Data halaman (T-025) sama
 * bentuknya dengan halaman unit — lihat `PageDataService`. Meta SEO (T-026)
 * dirender server lewat `MetaBuilder`, bukan dari React.
 */
final class PortalController
{
    public function __invoke(PageDataService $pageData, MetaBuilder $meta): View
    {
        return view('site', [
            'pageData' => $pageData->build(),
            'meta' => $meta->forPortal(),
        ]);
    }
}
