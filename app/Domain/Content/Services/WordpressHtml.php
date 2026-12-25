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

    /**
     * Elemen yang memulai dan mengakhiri satu baris teks, selain `CONTAINERS`.
     *
     * @var list<string>
     */
    private const LINE_BREAKS = ['p', 'li', 'ul', 'ol', 'blockquote', 'caption', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    /** Label dan data bisa terpotong sampai sejumlah baris ini. */
    private const LABEL_LINES = 3;

    /** Baris terbanyak yang ikut dibuang setelah label tanpa angka. */
    private const VALUE_LINES = 3;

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
        $blocks = $this->assemble($this->children($this->load($html), $image), 'p');

        return implode("\n", array_column($blocks, 1));
    }

    /** HTML tanpa baris berdata pribadi, untuk judul dan ringkasan. */
    public function withoutPersonalData(string $html): string
    {
        return $this->load($html)->innerHTML;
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

        $this->removePersonalLines($body);

        return $body;
    }

    /**
     * Teks dikelompokkan per baris menurut urutan dokumen, sehingga label dan
     * nilainya tetap berurutan apa pun elemen pembungkusnya. Diperiksa per
     * baris lebih dulu, lalu gabungan baris berdekatan (label terpotong `<br>`
     * atau paragraf).
     */
    private function removePersonalLines(Element $body): void
    {
        $collected = [[]];
        $this->collectLines($body, $collected);

        $lines = [];

        foreach ($collected as $nodes) {
            $data = array_map(static fn (Text $node): string => $node->data, $nodes);

            // Baris kosong atau tanda baca saja tidak dihitung.
            if (preg_match('/[\p{L}\p{N}]/u', implode('', $data)) === 1) {
                $lines[] = ['nodes' => $nodes, 'joined' => implode('', $data), 'spaced' => implode(' ', $data)];
            }
        }

        $matched = [];
        $bare = [];

        for ($size = 1; $size <= self::LABEL_LINES; $size++) {
            for ($start = 0; $start + $size <= count($lines); $start++) {
                $window = array_slice($lines, $start, $size);
                $indexes = range($start, $start + $size - 1);

                if (array_intersect_key($matched, array_flip($indexes)) !== []
                    || (! WordpressPersonalData::contains(implode(' ', array_column($window, 'joined')))
                        && ! WordpressPersonalData::contains(implode(' ', array_column($window, 'spaced'))))) {
                    continue;
                }

                $matched += array_fill_keys($indexes, true);

                if (array_filter(array_column($window, 'joined'), $this->holdsValue(...)) === []
                    && ! $this->holdsTextValue(implode(' ', array_column($window, 'joined')))) {
                    $bare[$start + $size - 1] = true;
                }
            }
        }

        // Label tanpa angka menunggu nilainya di baris-baris berikutnya; label
        // berurutan (mis. kolom Elementor) menunggu satu nilai masing-masing.
        $drop = $matched;
        $owed = 0;
        $patience = 0;

        foreach ($lines as $index => $line) {
            if (isset($bare[$index])) {
                $owed++;
                $patience = self::VALUE_LINES;
            } elseif ($owed > 0 && ! isset($matched[$index])) {
                $drop[$index] = true;

                if ($this->holdsValue($line['joined'])) {
                    $owed--;
                    $patience = self::VALUE_LINES;
                } elseif (--$patience === 0) {
                    $owed = 0;
                }
            }
        }

        foreach (array_keys($drop) as $index) {
            foreach ($lines[$index]['nodes'] as $node) {
                $node->data = '';
            }
        }
    }

    /**
     * Isian teks sesudah label (`Tempat Lahir : Tangerang`) sudah lengkap,
     * kecuali yang diminta tanggal atau isiannya masih bersambung (koma).
     */
    private function holdsTextValue(string $label): bool
    {
        return preg_match('/[:=][\s\x{A0}]*\p{L}.*(?<![,\s\x{A0}])[\s\x{A0}]*$/su', $label) === 1
            && preg_match('/\b(?:tanggal|tgl|TTL)\b/iu', $label) !== 1;
    }

    /**
     * Baris sudah berisi nilai: angka selain nomor urut di depannya, atau
     * isian kosong yang tertulis (`NUPTK : -`).
     */
    private function holdsValue(string $line): bool
    {
        return preg_match('/\d|[:=]\s*[-–—]+[\s\x{A0}]*$/u', (string) preg_replace('/^\s*\d{1,2}\s*[.)]/', '', $line)) === 1;
    }

    /**
     * @param  non-empty-list<list<Text>>  $lines
     *
     * @param-out non-empty-list<list<Text>>  $lines
     */
    private function collectLines(Node $node, array &$lines): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof Text) {
                $lines[count($lines) - 1][] = $child;

                continue;
            }

            if (! $child instanceof Element) {
                continue;
            }

            $breaks = in_array($child->localName, self::LINE_BREAKS, true)
                || in_array($child->localName, self::CONTAINERS, true);

            if ($breaks) {
                $lines[] = [];
            }

            $this->collectLines($child, $lines);

            if ($breaks) {
                $lines[] = [];
            }
        }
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
     * kosong. Data pribadi sudah dibuang `load()`.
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

            if (trim(strip_tags($content, '<img>')) !== '') {
                $blocks[] = $tag === null ? ['text', $content] : ['block', '<'.$tag.'>'.$content.'</'.$tag.'>'];
            }

            if ($type === 'block') {
                $blocks[] = ['block', $html];
            }
        }

        return $blocks;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
