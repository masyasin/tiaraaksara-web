<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Content\Enums\PartnerGroup;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Enums\SectionKey;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Download;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\HtmlSanitizer;
use App\Domain\Content\Services\PageCache;
use App\Models\Unit;
use Database\Seeders\Concerns\AttachesSeedPhotos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Teks dan gambar yang tampil di situs publik, ditanam **terbit** agar semuanya
 * bisa disunting dari admin (rancangan portal dinamis §6 dan §9).
 *
 * Hanya membuat yang belum ada: seksi dikunci per (kunci, jenjang), daftar
 * (pita, kurikulum, video, logo, hero) per kelompok, guru per nama, halaman per
 * slug. Isi yang sudah ada tidak pernah ditimpa. Dua pengecualian menyentuh
 * baris prototipe yang belum pernah disunting: pita versi lama disembunyikan,
 * dan tombol kedua hero diisi.
 *
 * Aman dijalankan lewat `DatabaseSeeder` (tanpa event model) maupun sendiri
 * (`db:seed --class=PortalContentSeeder`), jadi slug, sanitasi, dan cache
 * ditangani di sini, bukan diserahkan ke hook model.
 *
 * Halaman `profil` dan `kurikulum` sengaja tidak dibuat: isinya berasal dari
 * konten situs lama (`LegacyContentSeeder`, draf).
 */
final class PortalContentSeeder extends Seeder
{
    use AttachesSeedPhotos;

    /** Domain resmi pada rancangan §6.2; host lokal tidak memuatnya. */
    private const OFFICIAL_DOMAIN = 'tiaraaksara.sch.id';

    /**
     * Teks seksi beranda dan halaman bersama: kunci => [judul, paragraf, foto].
     *
     * @var array<string, array{0: string, 1: string|null, 2: array{0: string, 1: string}|null}>
     */
    private const SECTIONS = [
        'identitas' => ['Tiara Aksara', 'Sekolah Islam di Kota Tangerang', ['logo', 'Logo Tiara Aksara']],
        'angka' => ['Tiara Aksara dalam Angka', "tahun mendidik,\nberawal dari sebuah TPA", null],
        'jenjang' => ['Lima Pintu, Satu Keluarga', 'Setiap jenjang punya situsnya sendiri. Pilih pintu anak Anda untuk melihat program, keseharian, dan cara mendaftar.', null],
        // Tautan dan teks tombolnya di `SECTION_LINKS`.
        'lembaga-terkait' => [
            "Pondok Pesantren Daar el-'Allaamah",
            "Pondok Pesantren Daar el-'Allaamah adalah lembaga pendidikan pesantren di Leuwisadeng, Bogor, yang juga didirikan oleh K.H. Saiful Milah, S.Pd.I, yang akrab disapa Abah. Pesantren ini bernaung di bawah Yayasan Daar el-'Allaamah, terpisah dari Yayasan Lembaga Islam Tiara Aksara.",
            null,
        ],
        'kepala-sekolah' => ['Dipimpin Guru-Guru Terbaik', 'Kepala sekolah di tiap jenjang, mendampingi langsung keseharian belajar anak Anda.', null],
        // Sumber: beranda tiaraaksara.sch.id. Tanpa foto di sini: memakai foto ketua yayasan.
        'sambutan-ketua' => [
            'Selayang Pandang',
            'Dengan izin Allah SWT, Yayasan Tiara Aksara berkomitmen menyelenggarakan pendidikan Islam yang unggul. Kami berharap, sekolah ini menjadi wadah terbaik dalam membentuk generasi berilmu, beriman, dan berakhlak mulia.',
            null,
        ],
        'sambutan' => [
            'Berawal dari Sebuah TPA Kecil di Kampung Gebang',
            "Pada 25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur'an sederhana. Rintisan itu kini tumbuh menjadi Yayasan Lembaga Islam Tiara Aksara dengan lima jenjang pendidikan.\n\nTiara Aksara berarti mahkota ilmu: harapan agar ilmu menjadi kemuliaan yang dikenakan setiap anak sepanjang hidupnya.\n\n“Melahirkan generasi yang berilmu, beriman, dan berakhlak mulia.”",
            ['about', 'Halaman dan gedung sekolah Tiara Aksara'],
        ],
        'alasan' => ['Sepuluh Alasan Keluarga Memilih Kami', 'Yang paling sering disebut orang tua, dari mutu akademik hingga pembiasaan ibadah.', null],
        'kurikulum' => ['Kurikulum & Program Pembelajaran', 'Memadukan kurikulum nasional dengan nilai keislaman, didukung program akademik dan program khusus di setiap jenjang.', null],
        'fasilitas' => ['Tempat Anak Betah', 'Geser untuk melihat fasilitas. Juga tersedia ruang kelas ber-AC dan ruang bimbingan konseling.', null],
        'prestasi' => ['Prestasi Terbaru', 'Capaian terbaru siswa dan sekolah Tiara Aksara.', null],
        'galeri' => ['Hari-Hari yang Penuh Makna', 'Ibadah, seni, organisasi, dan belajar di luar kelas berjalan di semua jenjang, disesuaikan dengan usia.', null],
        'video' => ['Jejak Digital di Tiara Aksara', 'Rekaman keseharian, acara, dan karya siswa di kanal YouTube resmi kami.', null],
        'testimoni' => ['Kata Keluarga Tiara Aksara', null, null],
        'berita' => ['Kabar Sekolah', null, null],
        'agenda' => ['Agenda Terdekat', null, null],
        'alumni-ptn' => ['Jejak Alumni di PTN Favorit', 'Lulusan Tiara Aksara melanjutkan ke berbagai perguruan tinggi negeri.', null],
        'mitra-industri' => ['Kerja Sama Industri SMKIT', 'Mitra perusahaan untuk kunjungan industri, praktik kerja, dan penyaluran lulusan SMKIT.', null],
        'mitra-strategis' => ['Kemitraan Strategis Tiara Aksara', 'Perusahaan dan institusi yang mendukung program pendidikan Tiara Aksara.', null],
        'faq' => ['Yang Sering Ditanyakan', 'Pertanyaan umum seputar Tiara Aksara dan SPMB.', null],
        'ambulans' => [
            'Ambulans Gratis untuk Keluarga dan Warga Sekitar',
            self::AMBULANCE_INTRO,
            ['ambulans', 'Armada ambulans gratis Tiara Aksara'],
        ],
        'spmb' => ['Informasi SPMB', 'Penerimaan murid baru Tiara Aksara untuk TKQ, TKIT, SDIT, SMPIT, dan SMKIT. Panitia siap membantu dari konsultasi sampai kunjungan sekolah.', null],
        'footer' => ['Tiara Aksara', 'Sekolah Islam ramah anak berbasis Multiple Intelligence di Kota Tangerang, sejak 1997.', null],
    ];

    /**
     * Seksi bertombol: kunci => [tautan, teks tombol].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SECTION_LINKS = [
        'lembaga-terkait' => ['/daarel-allaamah', 'Kunjungi Website Pesantren'],
    ];

    private const AMBULANCE_INTRO = 'Tiara Aksara selalu berkomitmen menebar kebaikan dan kepedulian. Melalui program ambulans gratis, kami siap melayani murid, wali murid, dewan guru, serta masyarakat sekitar — wujud nyata nilai Islami yang mengajarkan berbagi, tolong-menolong, dan membantu sesama.';

    /** Sumber: tiaraaksara.sch.id/ambulance-gratis (halaman resmi yayasan). */
    private const AMBULANCE_TERMS = [
        'Biaya perjalanan (e-toll & bensin PP) ditanggung pengguna.',
        'Jika antar pulau, biaya kapal (PP) ditanggung pengguna.',
        'Mohon perhatikan konsumsi driver (makan, minum, kopi, rokok) secukupnya.',
        'Biaya steam mobil Rp 60.000 ditanggung pengguna.',
        'Berikan tip sepantasnya sebagai bentuk apresiasi untuk driver.',
    ];

    private const RIBBON = ["Tahfidz Al-Qur'an", 'Multiple Intelligence', 'Terakreditasi A', 'Pembiasaan Ibadah', 'Kelas Industri', 'Ramah Anak', 'Kolam Renang', 'Sejak 1997'];

    private const CURRICULUM = [
        'Kurikulum Nasional' => 'Capaian pembelajaran resmi tiap jenjang, dipadukan literasi, numerasi, dan keterampilan abad ke-21.',
        'Kurikulum Khas Islami' => 'Pelajaran diniyah — akidah, fikih, sirah, dan bahasa Arab — di setiap jenjang.',
        'Program Akademik' => 'Mata pelajaran inti dengan metode belajar aktif untuk kreativitas dan berpikir kritis.',
        'Program Khusus' => 'Bimbingan belajar tambahan, remedial, pengembangan minat bakat, hingga persiapan karier siswa SMKIT.',
    ];

    /**
     * Galeri "Jejak Digital" situs resmi; tiap ID diverifikasi lewat oEmbed
     * YouTube. Urutan = `video-1` … `video-9`.
     *
     * @var array<string, string>
     */
    private const VIDEOS = [
        'ONrVLuG27os' => 'Highlight wisuda Yayasan Lembaga Islam Tiara Aksara 2024',
        'QX0i0Gb1c4Y' => 'Podcast T.A.L.K — Hari Guru Nasional',
        'jCwCxuzmw1Y' => 'Teaser program spesial Ramadhan Tiara Aksara',
        'WFuIJHF7EL4' => 'Latihan dasar kepemimpinan & sertijab OSIS SMKIT',
        'dgnywbTYMDM' => 'Orasi & puisi memperingati Sumpah Pemuda',
        'SxxIgGlxeRQ' => 'Sketsa Ramadhan: latihan puasa untuk anak-anak',
        'PKDQvisBpR4' => 'Podcast: mengapa buku penting untuk anak?',
        'PQOlqRs-7Mg' => 'Leadership starts here',
        '5QpVhVxYpB8' => 'Bersholawat bersama Alma Esbeye di Maulid Nabi Muhammad SAW',
    ];

    /**
     * Kelompok => [awalan berkas, teks alt, nama sesuai tulisan pada logo].
     * Dua logo PTN pertama tak memuat nama kampus, jadi tidak ditebak.
     *
     * @var array<string, array{0: string, 1: string, 2: list<string>}>
     */
    private const PARTNERS = [
        'ptn' => ['ptn', 'Logo perguruan tinggi negeri', [
            'Perguruan tinggi negeri 1', 'Perguruan tinggi negeri 2', 'UIN Raden Mas Said Surakarta',
            'UIN Prof. KH. Saifuddin Zuhri', 'UIN Raden Intan Lampung', 'Universitas Jember',
        ]],
        'industri' => ['mitra-industri', 'Logo mitra industri', [
            'OPPO', 'Sosro', 'Mayora', 'Alfamart', 'Anteraja', 'Indomaret', 'PrimaFood', 'Alfamidi',
        ]],
        'strategis' => ['mitra-strategis', 'Logo mitra kemitraan strategis', [
            'Mitra Cerdas Nusantara', 'Bank Mandiri', 'Indogrosir', 'Penerbit Erlangga',
        ]],
    ];

    /**
     * Kepala jenjang (Masa Khidmat 2026–2027) dan ketua yayasan. Tanpa NUPTK
     * atau tanggal lahir: data pribadi tidak disimpan.
     *
     * @var list<array{name: string, position: string, photo: string, units: list<string>}>
     */
    private const LEADERS = [
        ['name' => 'H. Saiful Milah, S.Pd.I', 'position' => 'Ketua Yayasan', 'photo' => 'ketua-yayasan', 'units' => []],
        ['name' => 'Lisnawati, S.Pd.I', 'position' => 'Kepala TKQ & TKIT Tiara Aksara', 'photo' => 'kepala-tkit', 'units' => ['tkq', 'tkit']],
        ['name' => 'Fitria Rachmawati, S.P., S.Pd', 'position' => 'Kepala SDIT Tiara Aksara', 'photo' => 'kepala-sdit', 'units' => ['sdit']],
        ['name' => 'Sukma Sanjaya, S.Kom', 'position' => 'Kepala SMPIT Tiara Aksara', 'photo' => 'kepala-smpit', 'units' => ['smpit']],
        ['name' => 'H. Sayuti, S.Pd., M.Si', 'position' => 'Kepala SMK Tiara Aksara', 'photo' => 'kepala-smkit', 'units' => ['smkit']],
    ];

    /** Tombol kedua hero, per urutan slide prototipe. */
    private const HERO_LINKS = [
        ['/#jenjang', 'Lihat lima jenjang'],
        ['/#kehidupan', 'Lihat kegiatan siswa'],
        ['/#tentang', 'Tentang yayasan'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $units = Unit::query()->orderBy('sort_order')->get();

            $this->seedSections();
            $this->seedUnitSections($units);
            $this->seedRibbon();
            $this->seedCurriculum();
            $this->seedVideos();
            $this->seedPartners();
            $this->seedHero();
            $this->seedLeaders($units);
            $this->seedAmbulancePage();
            $this->seedBrochure();
        });

        app(PageCache::class)->bump();
    }

    private function seedSections(): void
    {
        foreach (SectionKey::cases() as $order => $key) {
            $section = self::SECTIONS[$key->value] ?? null;

            if ($section === null || $this->sectionExists($key->value, null)) {
                continue;
            }

            [$title, $body, $photo] = $section;
            $link = self::SECTION_LINKS[$key->value] ?? null;
            $block = $this->block('section', $title, $body, $order, [
                'label_small' => $key->value,
                ...($link === null ? [] : ['link_url' => $link[0], 'link_label' => $link[1]]),
            ]);

            if ($photo !== null) {
                $this->attach($block, $photo[0], MediaCollection::BLOCK_IMAGE, $photo[1]);
            }

            // Baris kedua `sambutan` = foto tambahan di bawah foto utamanya.
            if ($key === SectionKey::Sambutan) {
                $inset = $this->block('section', 'Foto sisipan sambutan', null, $order + 1, ['label_small' => $key->value]);
                $this->attach($inset, 'campus', MediaCollection::BLOCK_IMAGE, 'Lapangan dan kompleks sekolah dari atas');
            }
        }
    }

    /**
     * Teks halaman jenjang. `{jam}` diganti jam layanan saat ditampilkan.
     *
     * @param  Collection<int, Unit>  $units
     */
    private function seedUnitSections(Collection $units): void
    {
        foreach ($units as $unit) {
            $smk = $unit->slug === 'smkit';
            $short = (string) $unit->short_name;
            $sections = [
                'alasan' => ['Yang Kami Jaga di '.$short, 'Nilai yang sama dengan seluruh keluarga Tiara Aksara, diterjemahkan sesuai usia jenjang ini.'],
                'kurikulum' => $smk
                    ? ['Empat Kompetensi Keahlian', 'Didukung 15 perusahaan mitra untuk kunjungan industri dan praktik kerja.']
                    : ['Belajar di '.$short, 'Program utama yang dijalani siswa setiap pekan.'],
                // Judul seksinya di situs adalah `units.day_title`; blok ini hanya pengantarnya.
                'keseharian' => ['Pengantar jadwal harian '.$short, "Ritme yang menyeimbangkan ibadah, belajar, dan waktu untuk tumbuh.\n\nJadwal contoh; jadwal resmi dapat berbeda per kelas."],
                'faq' => ['Yang Sering Ditanyakan', 'Belum menemukan jawabannya? Tim SPMB siap membantu, {jam}.'],
                'spmb' => ['Kursi '.$unit->name.' terbatas.', 'Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.'],
                'berita' => ['Kabar '.$short, null],
            ];

            $order = 0;

            foreach ($sections as $key => [$title, $body]) {
                if (! $this->sectionExists($key, (int) $unit->getKey())) {
                    $this->block('section', $title, $body, $order, ['label_small' => $key, 'unit_id' => $unit->getKey()]);
                }

                $order++;
            }
        }
    }

    /**
     * Pita prototipe berisi kalimat panjang yang tidak pernah tampil di situs;
     * yang belum disentuh disembunyikan, lalu pita yang sekarang tampil dibuat.
     */
    private function seedRibbon(): void
    {
        $legacy = collect(PrototypeData::portalBlocks())->where('block_type', 'ribbon');

        foreach ($legacy as $block) {
            $this->untouched('ribbon', (string) $block['title'])
                ->where('body', (string) $block['body'])
                ->update(['status' => PublishStatus::Draft->value]);
        }

        $hasOwn = ContentBlock::query()
            ->whereNull('unit_id')
            ->where('block_type', 'ribbon')
            ->whereNotIn('title', $legacy->pluck('title')->all())
            ->exists();

        if ($hasOwn) {
            return;
        }

        foreach (self::RIBBON as $order => $title) {
            $this->block('ribbon', $title, null, $order);
        }
    }

    private function seedCurriculum(): void
    {
        if ($this->groupExists('curriculum')) {
            return;
        }

        $order = 0;

        foreach (self::CURRICULUM as $title => $body) {
            $this->block('curriculum', $title, $body, $order++);
        }
    }

    private function seedVideos(): void
    {
        if ($this->groupExists('video')) {
            return;
        }

        $order = 0;

        foreach (self::VIDEOS as $id => $title) {
            $block = $this->block('video', $title, null, $order++, ['label_small' => $id]);
            $this->attach($block, 'video-'.$order, MediaCollection::BLOCK_IMAGE, $title);
        }
    }

    private function seedPartners(): void
    {
        foreach (PartnerGroup::cases() as $group) {
            if ($this->groupExists('partner', $group->value)) {
                continue;
            }

            [$prefix, $alt, $names] = self::PARTNERS[$group->value];

            foreach ($names as $order => $name) {
                $block = $this->block('partner', $name, null, $order, ['label_small' => $group->value]);
                $this->attach($block, $prefix.'-'.($order + 1), MediaCollection::BLOCK_IMAGE, $alt);
            }
        }
    }

    private function seedHero(): void
    {
        $slides = array_values(collect(PrototypeData::portalBlocks())->where('block_type', 'hero')->all());

        if (! $this->groupExists('hero')) {
            foreach ($slides as $order => $slide) {
                [$url, $label] = self::HERO_LINKS[$order];
                $block = $this->block('hero', (string) $slide['title'], (string) $slide['body'], $order, ['link_url' => $url, 'link_label' => $label]);
                $this->attach($block, (string) $slide['photo'], MediaCollection::BLOCK_IMAGE, (string) $slide['alt']);
            }

            return;
        }

        foreach ($slides as $order => $slide) {
            [$url, $label] = self::HERO_LINKS[$order];

            $this->untouched('hero', (string) $slide['title'])
                ->whereNull('link_url')
                ->update(['link_url' => $url, 'link_label' => $label]);
        }
    }

    /**
     * @param  Collection<int, Unit>  $units
     */
    private function seedLeaders(Collection $units): void
    {
        foreach (self::LEADERS as $order => $leader) {
            if (Staff::query()->where('name', $leader['name'])->exists()) {
                continue;
            }

            $staff = Staff::query()->create([
                'name' => $leader['name'],
                'position' => $leader['position'],
                'is_leader' => true,
                'status' => PublishStatus::Published,
                'sort_order' => $order,
            ]);
            $staff->units()->sync($units->whereIn('slug', $leader['units'])->pluck('id')->all());
            $this->attach($staff, $leader['photo'], MediaCollection::STAFF_PHOTO, $leader['name']);
        }
    }

    private function seedAmbulancePage(): void
    {
        if (Page::query()->where('slug', 'ambulans')->exists()) {
            return;
        }

        $items = implode('', array_map(static fn (string $term): string => '<li>'.e($term).'</li>', self::AMBULANCE_TERMS));
        $page = new Page;
        $page->fill([
            'slug' => 'ambulans',
            'title' => 'Ambulans Gratis',
            'lead' => null,
            'body_html' => app(HtmlSanitizer::class)->clean('<p>'.e(self::AMBULANCE_INTRO).'</p><h2>Syarat dan Ketentuan Peminjaman</h2><ul>'.$items.'</ul>'),
            'status' => PublishStatus::Published,
        ]);
        $page->forceFill(['is_system' => true])->save();

        $this->attach($page, 'ambulans', MediaCollection::PAGE_COVER, 'Armada ambulans gratis Tiara Aksara');
    }

    /**
     * Tombol "Brosur dan biaya" yang tampil sekarang memakai pengaturan
     * `contact.brochure`; unduhan menggantikannya (rancangan §6.4).
     */
    private function seedBrochure(): void
    {
        $title = 'Brosur dan biaya';
        $url = (string) SiteSetting::get(SiteSetting::CONTACT_BROCHURE, '');

        if (! $this->isOfficialUrl($url) || Download::query()->published()->exists() || Download::query()->where('title', $title)->exists()) {
            return;
        }

        // Tanpa event: validasi model memakai `TIARA_DOMAIN`, yang di lokal
        // bukan domain resmi. Alamatnya sudah diperiksa `isOfficialUrl`.
        Download::withoutEvents(static fn (): Download => Download::query()->create([
            'unit_id' => null,
            'title' => $title,
            'url' => $url,
            'status' => PublishStatus::Published,
        ]));

    }

    private function isOfficialUrl(string $url): bool
    {
        if (Download::isAllowedUrl($url)) {
            return true;
        }

        $host = (string) parse_url($url, PHP_URL_HOST);

        return str_starts_with($url, 'https://')
            && preg_match('/[\x00-\x20\\\\@]/', $url) !== 1
            && ($host === self::OFFICIAL_DOMAIN || str_ends_with($host, '.'.self::OFFICIAL_DOMAIN));
    }

    private function sectionExists(string $key, ?int $unit): bool
    {
        return ContentBlock::query()
            ->where('block_type', ContentBlock::TYPE_SECTION)
            ->where('label_small', $key)
            ->where('unit_id', $unit)
            ->exists();
    }

    private function groupExists(string $type, ?string $label = null): bool
    {
        return ContentBlock::query()
            ->whereNull('unit_id')
            ->where('block_type', $type)
            ->when($label !== null, static fn ($query) => $query->where('label_small', $label))
            ->exists();
    }

    /**
     * Baris portal yang belum pernah disunting lewat admin.
     *
     * @return Builder<ContentBlock>
     */
    private function untouched(string $type, string $title)
    {
        return ContentBlock::query()
            ->whereNull('unit_id')
            ->where('block_type', $type)
            ->where('title', $title)
            ->whereNull('updated_by')
            ->where('lock_version', 1);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function block(string $type, string $title, ?string $body, int $order, array $extra = []): ContentBlock
    {
        return ContentBlock::query()->create([
            'unit_id' => null,
            'block_type' => $type,
            'title' => $title,
            'body' => $body,
            'status' => PublishStatus::Published,
            'sort_order' => $order,
            ...$extra,
        ]);
    }
}
