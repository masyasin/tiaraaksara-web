<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\MetaBuilder;
use App\Domain\Content\Services\PageDataService;
use Illuminate\Contracts\View\View;

/**
 * Halaman Informasi SPMB (`/spmb`, host apex). Data halamannya sama dengan
 * beranda portal; React memilih tampilannya dari alamat. Hanya informasi —
 * pendaftaran milik aplikasi SPMB (CLAUDE §7).
 */
final class SpmbPageController
{
    public function __invoke(PageDataService $pageData, MetaBuilder $meta): View
    {
        return view('site', ['pageData' => $pageData->build(), 'meta' => $meta->forSpmb()]);
    }
}
