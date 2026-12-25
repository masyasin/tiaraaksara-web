<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\MetaBuilder;
use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\RedirectResolver;
use App\Domain\Content\SiteContext;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Daftar & detail berita di portal dan subdomain unit (FR-004, T-028).
 *
 * Parameter rute dibaca lewat `$request->route()`: pada rute unit, argumen
 * diikat berdasar posisi, sehingga `{unit}` dari domain akan menggeser yang
 * lain (lihat `PreviewController`).
 */
final class NewsController
{
    public function __construct(
        private readonly PageDataService $pageData,
        private readonly MetaBuilder $meta,
    ) {}

    public function index(Request $request, SiteContext $context): View|RedirectResponse
    {
        $this->rejectEncodedPath($request);

        if ($redirect = $this->redirectInactiveUnit($request, $context)) {
            return $redirect;
        }

        $filter = $request->route('filter');
        $filter = is_string($filter) ? $filter : null;
        $page = $request->route('page');

        // Satu alamat untuk halaman pertama: tanpa segmen `halaman/1`.
        if ($page === '1') {
            return redirect()->to($request->getSchemeAndHttpHost().substr($request->getPathInfo(), 0, -strlen('/halaman/1')), 301);
        }

        $unit = $context->unit ?? $filter;
        $unitModel = $unit === null ? null : Unit::query()->where('slug', $unit)->where('is_active', true)->first();

        if ($unit !== null && $unitModel === null) {
            throw new NotFoundHttpException;
        }

        $page = $page === null ? 1 : (int) $page;
        $news = $this->pageData->newsIndex($unit, $page) ?? throw new NotFoundHttpException;

        $home = $context->unit === null ? route('site.home') : route('unit.home', ['unit' => $context->unit]);

        return view('site', [
            'pageData' => [...$this->pageData->build($context->unit), 'newsPage' => $news],
            'meta' => $this->meta->forNewsIndex($unitModel, $page, $request->getSchemeAndHttpHost().rtrim($request->getPathInfo(), '/'), $home),
        ]);
    }

    public function show(Request $request, SiteContext $context, RedirectResolver $redirects): View|RedirectResponse
    {
        $this->rejectEncodedPath($request);

        if ($redirect = $this->redirectInactiveUnit($request, $context)) {
            return $redirect;
        }

        $post = $this->pageData->newsPost((string) $request->route('slug'), $context->unit);

        if ($post === null) {
            return $this->redirectOldSlug($request, $context, $redirects);
        }

        return view('site', [
            'pageData' => [...$this->pageData->build($context->unit), 'newsPage' => $this->pageData->newsShow($post, $context->unit)],
            'meta' => $this->meta->forNewsPost($post),
        ]);
    }

    /**
     * BR-011: pengalihan slug lama dicatat untuk domain utama dan ditangani
     * `HandleRedirects` di sana; di subdomain unit dicari di sini.
     */
    private function redirectOldSlug(Request $request, SiteContext $context, RedirectResolver $redirects): RedirectResponse
    {
        if ($context->isUnit()) {
            $domain = (string) config('tiara.domain');
            $match = $redirects->resolve($domain, $request->getPathInfo());

            if ($match !== null && $match['to'] !== null) {
                $to = str_starts_with($match['to'], '/') ? $request->getScheme().'://'.$domain.$match['to'] : $match['to'];

                return redirect()->to($to, $match['status']);
            }
        }

        throw new NotFoundHttpException;
    }

    /**
     * Alamat berita hanya huruf, angka, dan `-`. Tanpa penolakan ini, tiap
     * variasi percent-encoding menjadi entri cache halaman tersendiri.
     */
    private function rejectEncodedPath(Request $request): void
    {
        if (str_contains($request->getPathInfo(), '%')) {
            throw new NotFoundHttpException;
        }
    }

    /**
     * BR-007: unit nonaktif dialihkan 301 ke portal dengan path tetap.
     */
    private function redirectInactiveUnit(Request $request, SiteContext $context): ?RedirectResponse
    {
        if ($context->unit === null || Unit::query()->where('slug', $context->unit)->where('is_active', true)->exists()) {
            return null;
        }

        return redirect()->to($request->getScheme().'://'.config('tiara.domain').$request->getRequestUri(), 301);
    }
}
