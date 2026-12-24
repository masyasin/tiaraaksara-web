<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\PageDataService;
use Illuminate\View\View;

/**
 * Halaman portal yayasan (apex domain, 03 §5). Data halaman (T-025) sama
 * bentuknya dengan halaman unit — lihat `PageDataService`.
 */
final class PortalController
{
    public function __invoke(PageDataService $pageData): View
    {
        return view('site', ['pageData' => $pageData->build()]);
    }
}
