<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use Closure;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Meratakan markup WordPress/Elementor menjadi HTML sederhana.
 *
 * `HtmlSanitizer` membuang elemen di luar allowlist **beserta isinya**,
 * sedangkan teks situs lama terbungkus `div`/`section`/`span` berlapis. Kelas
 * ini membuka bungkus itu lebih dulu; sanitasi tetap dilakukan model saat
 * menyimpan (SEC-009).
 */
final class WordpressHtml
{
    private const DROPPED = 'script,style,noscript,template,form,input,button,select,textarea,nav,svg,object,embed,video,audio,'
        .'.elementor-post-info,.elementor-widget-post-info,.elementor-post-navigation,.elementor-widget-post-navigation,'
        .'.elementor-widget-share-buttons,.elementor-share-buttons,.sharedaddy,.elementor-widget-form';

    /** @var list<string> */
    private const CONTAINERS = [
        'div', 'section', 'article', 'aside', 'header', 'footer', 'main', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'center', 'dl', 'dt', 'dd', 'pre', 'address',
    ];

    /** Blok sebelumnya hanya label data pribadi: nilainya ada di blok ini. */
    private bool $dropNext = false;

    /**
     * Gambar yang dirujuk isi, berurutan.
     *
     * @return list<array{key: string, id: int|null, url: string}>
     */
    public function images(string $html): array
    {
        $images = [];

        foreach ($this->load($html)->querySelectorAll('img') as $element) {
            $ref = $element instanceof Element ? $this->reference($element) : null;

            if ($ref !== null) {
                $images[] = $ref;
            }
        }

        return $images;
    }

    /**
     * @param  Closure(array{key: string, id: int|null, url: string}): ?array{src: string, alt: string, width: int, height: int}  $image
     */
    public function convert(string $html, Closure $image): string
    {
        $this->dropNext = false;

        $blocks = $this->assemble($this->children($this->load($html), $image), 'p');

        return implode("\n", array_column($blocks, 1));
    }

    public function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/\[(?:…|\.\.\.)\]/u', '', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function load(string $html): Element
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, LIBXML_NOERROR, 'UTF-8');
        $body = $document->body;
        assert($body instanceof Element);

        foreach ($body->querySelectorAll(self::DROPPED) as $element) {
            if ($element instanceof Element) {
                $element->remove();
            }
        }

        foreach ($body->querySelectorAll('table') as $table) {
            if ($table instanceof Element && WordpressPersonalData::contains($this->cellText($table))) {
                $table->remove();
            }
        }

        foreach ($body->querySelectorAll('iframe') as $frame) {
            if (! $frame instanceof Element) {
                continue;
            }

            $source = (string) $frame->getAttribute('src');

            if (preg_match('#^https://(?:www\.)?(?:youtube(?:-nocookie)?\.com|youtu\.be)/#i', $source) !== 1) {
                $frame->remove();

                continue;
            }

            $link = $document->createElement('a');
            $link->setAttribute('href', $source);
            $link->textContent = 'Tonton video';
            $paragraph = $document->createElement('p');
            $paragraph->appendChild($link);
            $frame->replaceWith($paragraph);
        }

        // Galeri Elementor menyimpan foto penuh di tautan, bukan di <img>.
        foreach ($body->querySelectorAll('a.e-gallery-item') as $anchor) {
            if (! $anchor instanceof Element) {
                continue;
            }

            $image = $document->createElement('img');
            $image->setAttribute('src', (string) $anchor->getAttribute('href'));
            $anchor->replaceWith($image);
        }

        return $body;
    }

    private function cellText(Element $table): string
    {
        $cells = [];

        foreach ($table->querySelectorAll('td,th,caption') as $cell) {
            $cells[] = (string) $cell->textContent;
        }

        return $cells === [] ? (string) $table->textContent : implode(' ', $cells);
    }

    /**
     * @return array{key: string, id: int|null, url: string}|null
     */
    private function reference(Element $image): ?array
    {
        $url = trim((string) ($image->getAttribute('data-lazy-src')
            ?? $image->getAttribute('data-src')
            ?? $image->getAttribute('src')));

        if ($url === '' || str_starts_with($url, 'data:')) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        $id = preg_match('/\bwp-image-(\d+)\b/', (string) $image->getAttribute('class'), $match) === 1
            ? (int) $match[1]
            : null;

        return ['key' => $id === null ? 'url:'.$url : 'id:'.$id, 'id' => $id, 'url' => $url];
    }

    /**
     * Isi sebuah simpul sebagai deretan potongan `inline`, `block`, atau
     * `break` (batas paragraf).
     *
     * @return list<array{0: string, 1: string}>
     */
    private function children(Node $node, Closure $image): array
    {
        $segments = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof Text) {
                $segments[] = ['inline', $this->escape((string) preg_replace('/\s+/u', ' ', $child->data))];
            } elseif ($child instanceof Element) {
                array_push($segments, ...$this->element($child, $image));
            }
        }

        return $segments;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function element(Element $element, Closure $image): array
    {
        $tag = (string) $element->localName;

        if ($tag === 'br') {
            return [['inline', '<br>']];
        }

        if ($tag === 'hr') {
            return [['block', '<hr>']];
        }

        if ($tag === 'img') {
            return $this->image($element, $image);
        }

        if ($tag === 'ul' || $tag === 'ol') {
            $items = $this->listItems($element, $image);

            return $items === '' ? [] : [['block', '<'.$tag.'>'.$items.'</'.$tag.'>']];
        }

        $children = $this->children($element, $image);

        if (preg_match('/^h[1-6]$/', $tag) === 1) {
            $level = min(4, max(2, (int) $tag[1]));

            return $this->bounded($this->assemble($children, 'h'.$level));
        }

        if ($tag === 'p' || $tag === 'li') {
            return $this->bounded($this->assemble($children, 'p'));
        }

        if ($tag === 'blockquote') {
            $inner = implode('', array_column($this->assemble($children, 'p'), 1));

            return $inner === '' ? [] : [['block', '<blockquote>'.$inner.'</blockquote>']];
        }

        if (in_array($tag, self::CONTAINERS, true)) {
            return $this->bounded($children);
        }

        if (in_array($tag, ['a', 'strong', 'b', 'em', 'i', 'u', 's'], true)) {
            return $this->inline($element, $tag, $children);
        }

        return $children;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $segments
     * @return list<array{0: string, 1: string}>
     */
    private function bounded(array $segments): array
    {
        return [['break', ''], ...$segments, ['break', '']];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $children
     * @return list<array{0: string, 1: string}>
     */
    private function inline(Element $element, string $tag, array $children): array
    {
        foreach ($children as [$type]) {
            if ($type !== 'inline') {
                return $children;
            }
        }

        $inner = implode('', array_column($children, 1));

        if (trim(strip_tags($inner, '<img>')) === '') {
            return $children;
        }

        if ($tag !== 'a') {
            return [['inline', '<'.$tag.'>'.$inner.'</'.$tag.'>']];
        }

        $href = $this->href((string) $element->getAttribute('href'));
        // Foto yang menautkan ke berkas aslinya: tautannya tidak dipertahankan.
        $toImage = $href !== null && str_contains($inner, '<img') && preg_match('/\.(?:jpe?g|png|webp|gif)$/i', $href) === 1;

        if ($href === null || $toImage) {
            return $children;
        }

        return [['inline', '<a href="'.$this->escape($href).'">'.$inner.'</a>']];
    }

    /**
     * Tautan formulir pendaftaran lama diganti `/daftar`: pendaftaran hanya
     * boleh menuju host SPMB yang diizinkan.
     */
    private function href(string $href): ?string
    {
        $href = trim($href);

        if ($href === '' || str_starts_with($href, '#')) {
            return null;
        }

        if (str_starts_with($href, '//')) {
            $href = 'https:'.$href;
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));

        if ($host === 'ziadsistem.com' || str_ends_with($host, '.ziadsistem.com')) {
            return '/daftar';
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);

        return $scheme === null || in_array(strtolower((string) $scheme), ['http', 'https', 'mailto', 'tel'], true)
            ? $href
            : null;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function image(Element $element, Closure $image): array
    {
        $ref = $this->reference($element);
        $meta = $ref === null ? null : $image($ref);

        if ($meta === null) {
            return [];
        }

        return [['inline', sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d">',
            $this->escape($meta['src']),
            $this->escape($meta['alt']),
            $meta['width'],
            $meta['height'],
        )]];
    }

    private function listItems(Element $list, Closure $image): string
    {
        $items = '';

        foreach ($list->childNodes as $child) {
            if (! $child instanceof Element) {
                continue;
            }

            if ($child->localName !== 'li') {
                $items .= $this->listItems($child, $image);

                continue;
            }

            $inner = '';
            $previousText = false;

            foreach ($this->assemble($this->children($child, $image), null) as [$type, $html]) {
                $inner .= ($previousText && $type === 'text' ? '<br>' : '').$html;
                $previousText = $type === 'text';
            }

            $items .= $inner === '' ? '' : '<li>'.$inner.'</li>';
        }

        return $items;
    }

    /**
     * Gabungkan potongan inline yang berurutan menjadi blok, buang yang
     * kosong dan yang memuat data pribadi.
     *
     * @param  list<array{0: string, 1: string}>  $segments
     * @return list<array{0: string, 1: string}> `text` = hasil gabungan inline
     */
    private function assemble(array $segments, ?string $tag): array
    {
        $blocks = [];
        $run = '';

        foreach ([...$segments, ['break', '']] as [$type, $html]) {
            if ($type === 'inline') {
                $run .= $html;

                continue;
            }

            $content = (string) preg_replace('/^(?:\s|\x{A0}|<br>)+|(?:\s|\x{A0}|<br>)+$/u', '', $run);
            $run = '';

            if (trim(strip_tags($content, '<img>')) !== '' && ! $this->isPersonal($content)) {
                $blocks[] = $tag === null ? ['text', $content] : ['block', '<'.$tag.'>'.$content.'</'.$tag.'>'];
            }

            if ($type === 'block') {
                $blocks[] = ['block', $html];
            }
        }

        return $blocks;
    }

    private function isPersonal(string $content): bool
    {
        $text = $this->plainText($content);

        if ($this->dropNext) {
            $this->dropNext = false;

            return true;
        }

        if (! WordpressPersonalData::contains($text)) {
            return false;
        }

        $this->dropNext = preg_match('/\d/', $text) !== 1;

        return true;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
