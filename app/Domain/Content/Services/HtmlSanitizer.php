<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Dom\HTMLDocument;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanitasi HTML berita (SEC-009): allowlist tag/atribut lewat
 * `symfony/html-sanitizer`, skema tautan dibatasi, dan tautan eksternal
 * diberi `rel="noopener nofollow"`.
 *
 * Dipanggil saat simpan (model `Post`, form) **dan** saat render (T-025);
 * hasilnya idempoten, jadi memanggil dua kali aman.
 */
final class HtmlSanitizer
{
    /**
     * Batas masukan 2 MB. Bawaan Symfony hanya 20.000 karakter dan
     * **memotong diam-diam** sisanya, yang akan merusak berita panjang.
     */
    private const MAX_INPUT_LENGTH = 2_000_000;

    private ?SymfonySanitizer $engine = null;

    public function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        return $this->markExternalLinks($this->engine()->sanitize($html));
    }

    private function engine(): SymfonySanitizer
    {
        return $this->engine ??= new SymfonySanitizer($this->config());
    }

    private function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withMaxInputLength(self::MAX_INPUT_LENGTH);

        foreach (['p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote'] as $element) {
            $config = $config->allowElement($element);
        }

        return $config
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height']);
    }

    /**
     * Tautan ke luar situs mendapat `rel="noopener nofollow"`. Masukan sudah
     * disanitasi, sehingga DOM di sini hanya dipakai untuk menambah atribut.
     */
    private function markExternalLinks(string $html): string
    {
        if (! str_contains($html, '<a ')) {
            return $html;
        }

        $document = HTMLDocument::createFromString('<body>'.$html.'</body>', LIBXML_NOERROR);

        foreach ($document->getElementsByTagName('a') as $link) {
            $href = $link->getAttribute('href');

            if ($href !== '' && $this->isExternal($href)) {
                $link->setAttribute('rel', 'noopener nofollow');
            }
        }

        return $document->body->innerHTML;
    }

    /**
     * Eksternal = skema http(s) dengan host di luar domain situs ini
     * (apex maupun subdomain unit). Path relatif, `mailto:`, dan `tel:`
     * bukan tautan keluar.
     */
    private function isExternal(string $href): bool
    {
        $parts = parse_url($href);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host']);
        $domain = strtolower((string) config('tiara.domain'));

        return $host !== $domain && ! str_ends_with($host, '.'.$domain);
    }
}
