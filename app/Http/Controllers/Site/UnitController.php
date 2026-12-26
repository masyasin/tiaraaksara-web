<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\MetaBuilder;
use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman unit (`/sd` dsb., ADR-009). BR-007: unit nonaktif
 * (`is_active = 0`) dialihkan 301 ke portal dengan query tetap,
 * bukan 404 — datanya tetap ada, hanya disembunyikan dari situs publik.
 * Meta SEO (T-026) dirender server lewat `MetaBuilder`, bukan dari React.
 */
final class UnitController
{
    public function __invoke(Request $request, SiteContext $context, PageDataService $pageData, SubPageDataService $subPages, MetaBuilder $meta): View|RedirectResponse
    {
        $unit = Unit::query()->where('slug', $context->unit)->first();

        if (! $unit instanceof Unit || ! $unit->is_active) {
            // Sisa alamat sesudah path jenjang: kosong atau query.
            $rest = substr($request->getRequestUri(), strlen('/'.SiteContext::pathFor((string) $context->unit)));

            return redirect()->to($request->getSchemeAndHttpHost().'/'.ltrim($rest, '/'), 301);
        }

        return view('site', [
            'pageData' => [...$pageData->build($context->unit), 'page' => $subPages->unit($unit)],
            'meta' => $meta->forUnit($unit),
        ]);
    }
}
