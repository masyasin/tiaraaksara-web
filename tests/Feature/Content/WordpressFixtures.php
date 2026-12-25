<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
 * Situs WordPress tiruan untuk uji impor (tanpa jaringan). Bentuk JSON
 * mengikuti REST API `wp/v2` situs lama.
 */

/** JPEG polos dari GD, tanpa metadata. */
function wpJpeg(int $width = 600, int $height = 400): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 29, 95, 168));

    ob_start();
    imagejpeg($image, null, 80);
    $bytes = (string) ob_get_clean();

    imagedestroy($image);

    return $bytes;
}

final class WpFakeSite
{
    public const BASE = 'https://tiaraaksara.sch.id';

    /** @var list<array<string, mixed>> */
    public array $categories = [
        ['id' => 18, 'name' => 'Sekolah Dasar Islam Terpadu (SDIT)', 'slug' => 'online-course'],
        ['id' => 19, 'name' => "Taman Pendidikan Qur'an (TPQ)", 'slug' => 'seo-optimize'],
        ['id' => 16, 'name' => 'Yayasan Lembaga Islam Tiara Aksara', 'slug' => 'digital-marketing'],
    ];

    /** @var list<array<string, mixed>> */
    public array $posts = [];

    /** @var list<array<string, mixed>> */
    public array $media = [];

    /** @var array<int, array<string, mixed>> */
    public array $pages = [];

    /** @var array<string, string> path berkas => isi */
    public array $files = [];

    /** @var array<string, int> path => status galat */
    public array $fail = [];

    /** @var array<string, string> path => Location (302) */
    public array $moved = [];

    public function url(string $name): string
    {
        return self::BASE.'/wp-content/uploads/a/'.$name;
    }

    /** Daftarkan satu berkas media beserta isinya. */
    public function addMedia(int $id, string $name, ?int $filesize = 1000, string $mime = 'image/jpeg', ?string $bytes = null): void
    {
        $url = $this->url($name);
        $this->files['/wp-content/uploads/a/'.$name] = $bytes ?? wpJpeg();
        $this->media[] = [
            'id' => $id,
            'source_url' => $url,
            'mime_type' => $mime,
            'media_details' => [
                'width' => 600,
                'height' => 400,
                'filesize' => $filesize,
                'sizes' => [],
            ],
        ];
    }

    /**
     * @param  list<int>  $categories
     */
    public function addPost(int $id, string $slug, string $title, string $content, array $categories, int $featured = 0, string $date = '2024-03-05T02:00:00'): void
    {
        $this->posts[] = [
            'id' => $id,
            'date_gmt' => $date,
            'slug' => $slug,
            'link' => self::BASE.'/'.$slug.'/',
            'title' => ['rendered' => $title],
            'content' => ['rendered' => $content],
            'excerpt' => ['rendered' => '<p>Ringkasan '.$id.' [&hellip;]</p>'],
            'featured_media' => $featured,
            'categories' => $categories,
        ];
    }

    public function addPage(int $id, string $slug, string $content = '', ?string $path = null): void
    {
        $this->pages[$id] = [
            'id' => $id,
            'slug' => $slug,
            'link' => self::BASE.($path ?? '/'.$slug.'/'),
            'title' => ['rendered' => ucfirst($slug)],
            'content' => ['rendered' => $content],
        ];
    }

    public function install(): void
    {
        Http::preventStrayRequests();

        Http::fake(function (Request $request) {
            $parts = parse_url($request->url());
            $path = $parts['path'] ?? '/';
            parse_str($parts['query'] ?? '', $query);

            if (($parts['host'] ?? '') !== 'tiaraaksara.sch.id') {
                return Http::response('host asing', 418);
            }

            if (isset($this->fail[$path])) {
                return Http::response('galat', $this->fail[$path]);
            }

            if (isset($this->moved[$path])) {
                return Http::response('', 302, ['Location' => $this->moved[$path]]);
            }

            if (isset($this->files[$path])) {
                return Http::response($this->files[$path], 200, ['Content-Type' => 'image/jpeg']);
            }

            if (preg_match('#^/wp-json/wp/v2/pages/(\d+)$#', $path, $match) === 1) {
                $page = $this->pages[(int) $match[1]] ?? null;

                return $page === null ? Http::response([], 404) : Http::response($page);
            }

            $list = match ($path) {
                '/wp-json/wp/v2/categories' => $this->categories,
                '/wp-json/wp/v2/posts' => $this->posts,
                '/wp-json/wp/v2/media' => $this->media,
                '/wp-json/wp/v2/pages' => array_values(array_map(
                    static fn (array $page): array => array_diff_key($page, ['content' => 1]),
                    $this->pages,
                )),
                default => null,
            };

            if ($list === null) {
                return Http::response([], 404);
            }

            $perPage = max(1, (int) ($query['per_page'] ?? 10));
            $page = max(1, (int) ($query['page'] ?? 1));

            return Http::response(
                array_slice($list, ($page - 1) * $perPage, $perPage),
                200,
                ['X-WP-TotalPages' => (string) max(1, (int) ceil(count($list) / $perPage))],
            );
        });
    }
}

/**
 * Situs contoh: dua berita, halaman fasilitas/galeri/unit, dan data pribadi
 * yang sengaja diselipkan untuk dipastikan tidak ikut tersimpan.
 */
function wpSampleSite(): WpFakeSite
{
    $site = new WpFakeSite;

    $site->addMedia(501, 'sampul.jpg');
    $site->addMedia(502, 'dua.jpg');
    $site->addMedia(503, 'tiga.jpg');
    $site->addMedia(504, 'raksasa.jpg', 20 * 1024 * 1024);
    $site->addMedia(601, 'munaqosyah-1.jpg');
    $site->addMedia(602, 'munaqosyah-2.jpg');
    $site->addMedia(603, 'kelas-1.jpg');

    $isi = '<div class="elementor elementor-101"><section><div>'
        .'<ul class="elementor-icon-list-items elementor-post-info"><li>5 Maret 2024</li></ul></div>'
        .'<div class="elementor-widget-container"><p><span style="color:red">Siswa <strong>SDIT</strong> juara.</span></p></div>'
        .'<figure class="wp-block-image"><img class="wp-image-502" src="'.$site->url('dua.jpg').'"/></figure>'
        .'<a class="e-gallery-item" href="'.$site->url('tiga.jpg').'"><div class="e-gallery-image"></div></a>'
        .'<img src="https://jahat.example.com/pelacak.jpg">'
        .'<p>NUPTK: 1234567890123456</p>'
        .'<p>Tempat, Tanggal Lahir: Tangerang, 1 Januari 1990</p>'
        .'<p>Tempat/Tgl Lahir</p><p>Rahasiakota, 2 Februari 1991</p>'
        .'<table><tr><th>Nama</th><th>Tempat Lahir</th></tr><tr><td>Fulan</td><td>Rahasiadesa</td></tr></table>'
        .'<p><a href="https://tiaraaksara.ziadsistem.com/register">Daftar di sini</a></p>'
        .'<script>alert(1)</script></section></div>';

    $site->addPost(101, 'lomba-%f0%9f%8e%89-sdit', 'Lomba &#8211; SDIT', $isi, [18], 501);
    $site->addPost(
        102,
        'kabar-yayasan',
        'Kabar Yayasan',
        '<p>Maulid: Nabi lahir pada 12 Rabiul Awal. NUPTK 9876543210987654.</p><p>Kegiatan berjalan lancar.</p>'
            .'<img class="wp-image-504" src="'.$site->url('raksasa.jpg').'">',
        [16],
    );

    $site->addPage(11, 'ruang-kelas', '<p>Ruang</p><img src="'.$site->url('kelas-1.jpg').'">');
    $site->addPage(12, 'munaqosyah', '<img src="'.$site->url('munaqosyah-1.jpg').'">'
        .'<img class="wp-image-602" src="'.$site->url('munaqosyah-2.jpg').'">'
        .'<img src="'.$site->url('star-1.webp').'">');
    $site->addPage(13, 'gallery', '<img src="'.$site->url('munaqosyah-1.jpg').'">');
    $site->addPage(14, 'sdit-tiara-aksara');
    $site->addPage(15, 'shop');
    $site->addPage(16, 'home-clone-2', '', '/');
    $site->addPage(17, 'percobaan-database-5', '<p>NUPTK 1111222233334444</p>');

    return $site;
}
