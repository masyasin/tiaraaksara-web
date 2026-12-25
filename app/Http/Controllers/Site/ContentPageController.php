<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\MetaBuilder;
use App\Domain\Content\Services\PageDataService;
use App\Domain\Content\Services\SubPageDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Halaman domain utama selain beranda, SPMB, dan berita (rancangan §5.2).
 */
final class ContentPageController
{
    public function __construct(
        private readonly PageDataService $pageData,
        private readonly SubPageDataService $subPages,
        private readonly MetaBuilder $meta,
    ) {}

    public function system(Request $request): View
    {
        return $this->text(ltrim($request->getPathInfo(), '/'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $slug = (string) $request->route('slug');

        // Halaman bawaan punya alamat pendek.
        if (isset(SubPageDataService::SYSTEM_PAGES[$slug])) {
            return redirect()->to($request->getSchemeAndHttpHost().'/'.$slug, 301);
        }

        return $this->text($slug);
    }

    public function facilities(): View
    {
        return $this->render($this->subPages->facilities(), $this->meta->forPage('Fasilitas', route('site.facilities')));
    }

    public function facility(Request $request): View
    {
        $data = $this->subPages->facility((string) $request->route('slug')) ?? throw new NotFoundHttpException;

        return $this->render($data, $this->meta->forPage(
            $data['name'],
            route('site.facilities.show', ['slug' => $data['slug']]),
            $data['description'],
            imagePath: $data['image']['src'] ?? null,
            parents: ['Fasilitas' => route('site.facilities')],
        ));
    }

    public function achievements(): View
    {
        return $this->render($this->subPages->achievements(), $this->meta->forPage('Prestasi', route('site.achievements')));
    }

    public function albums(): View
    {
        return $this->render($this->subPages->albums(), $this->meta->forPage('Galeri', route('site.albums')));
    }

    public function album(Request $request): View
    {
        $data = $this->subPages->album((string) $request->route('slug')) ?? throw new NotFoundHttpException;

        return $this->render($data, $this->meta->forPage(
            $data['title'],
            route('site.albums.show', ['slug' => $data['slug']]),
            $data['description'],
            imagePath: $data['photos'][0]['src'] ?? null,
            parents: ['Galeri' => route('site.albums')],
        ));
    }

    public function events(): View
    {
        return $this->render($this->subPages->events(), $this->meta->forPage('Agenda', route('site.events')));
    }

    public function downloads(): View
    {
        return $this->render($this->subPages->downloads(), $this->meta->forPage('Unduhan', route('site.downloads')));
    }

    private function text(string $slug): View
    {
        $page = $this->subPages->publishedPage($slug) ?? throw new NotFoundHttpException;
        $data = $this->subPages->page($page);
        $url = isset(SubPageDataService::SYSTEM_PAGES[$slug])
            ? route(SubPageDataService::SYSTEM_PAGES[$slug])
            : route('site.pages.show', ['slug' => $slug]);

        return $this->render($data, $this->meta->forPage(
            $data['title'],
            $url,
            $page->seo_description ?: $data['lead'],
            $page->seo_title,
            $data['image']['src'] ?? null,
        ));
    }

    /**
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $meta
     */
    private function render(array $page, array $meta): View
    {
        return view('site', [
            'pageData' => [...$this->pageData->build(), 'page' => $page],
            'meta' => $meta,
        ]);
    }
}
