<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Album;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Models\Facility;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Staff;
use App\Domain\Content\Services\PageCache;
use App\Models\Unit;
use Database\Seeders\Concerns\AttachesSeedPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Halaman jenjang Pesantren dari profil resmi Pondok Pesantren Daar
 * el-'Allaamah (proposal 24 Maret 2025). Semuanya bisa disunting dari panel.
 *
 * Berjalan hanya selama slogan jenjang masih bawaan prototipe, dan hanya
 * mengganti kolom yang belum disunting. Nomor rekening dan nomor dokumen
 * legalitas di profil sengaja tidak dimuat.
 */
final class PesantrenProfileSeeder extends Seeder
{
    use AttachesSeedPhotos;

    private const PROTOTYPE_TAGLINE = "Hidup bersama Al-Qur'an, siang dan malam";

    private const NAME = "Pondok Pesantren Daar el-'Allaamah";

    private const ADDRESS = 'Jln. Raya Sadeng RT01/02, Sadeng, Leuwisadeng, Kabupaten Bogor, Jawa Barat';

    /**
     * Kolom teks: kolom => [nilai prototipe, nilai profil].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const PROFILE = [
        'name' => ['Pesantren Tiara Aksara', self::NAME],
        'full_name' => ['Pondok Pesantren Tiara Aksara', self::NAME],
        'arabic_name' => ['مَعْهَدُ تِيَارَا أَكْسَارَا', 'مَعْهَدُ دَارِ الْعَلَّامَةِ'],
        'age_label' => ['Santri jenjang SMP & SMK', 'Santri jenjang SMP'],
        'tagline' => [self::PROTOTYPE_TAGLINE, 'Faith, Knowledge, Nature'],
        'intro' => [
            "Pesantren Tiara Aksara menghadirkan kehidupan berasrama yang berpusat pada Al-Qur'an, kitab, dan kemandirian, sambil santri tetap menempuh pendidikan formal di lingkungan Tiara Aksara.",
            "Pondok Pesantren Daar el-'Allaamah memadukan keimanan, ilmu, dan kepedulian pada alam. Santri jenjang SMP belajar dengan kurikulum pesantren, nasional, dan kealaman di Leuwisadeng, Kabupaten Bogor.",
        ],
        'seo_title' => ['Pesantren Tiara Aksara', self::NAME],
        'seo_description' => [self::PROTOTYPE_TAGLINE, 'Pesantren berwawasan global dan ramah lingkungan di Leuwisadeng, Bogor: kurikulum pesantren, nasional, dan kealaman untuk santri SMP.'],
    ];

    /** Palet logo pesantren. */
    private const THEME = [
        'brand' => '#00706E',
        'deep' => '#053B3A',
        'accent' => '#92DC6B',
        'soft' => '#E6F7F2',
        'brand_dark' => '#4FD3D1',
        'soft_dark' => '#0E2A28',
        'night' => true,
    ];

    private const FACTS = [
        ['label' => 'Jenjang', 'value' => 'SMP'],
        ['label' => 'Lokasi', 'value' => 'Leuwisadeng, Bogor'],
        ['label' => 'Luas lahan', 'value' => '59.843 m²'],
        ['label' => 'Kurikulum', 'value' => 'Pesantren, nasional, kealaman'],
    ];

    private const PILLARS = [
        ['title' => 'Kurikulum Pesantren', 'description' => 'Membentuk santri dengan pemahaman agama yang mendalam, akhlak karimah, dan keterampilan yang bermanfaat dalam kehidupan.'],
        ['title' => 'Kurikulum Nasional', 'description' => 'Mengikuti kebijakan nasional, dengan keluwesan untuk kebutuhan, budaya, dan karakter pondok pesantren.'],
        ['title' => 'Kurikulum Kealaman', 'description' => 'Alam sebagai ruang belajar utama: pengalaman langsung, eksplorasi, dan kesadaran ekologis.'],
    ];

    private const VISION = "Menjadi Pondok Pesantren terbaik berwawasan global yang ramah lingkungan melalui peningkatan keimanan dan keilmuan sesuai ajaran al-Qur'an dan al-Sunnah.";

    private const MISSIONS = [
        'Membina dan mengantarkan santri memiliki wawasan global yang ramah lingkungan dengan penyediaan berbagai program berdasarkan kurikulum pesantren, kurikulum nasional, dan kurikulum kealaman.',
        "Membina santri agar menjadi manusia berakhlak mulia serta memiliki keimanan yang tinggi berdasarkan pemahaman esensi agama menurut al-Qur'an dan al-Sunnah, Sirah Nabawiyyah, serta peradaban Islam.",
        'Mengembangkan keilmuan, bakat, dan minat santri dengan kurikulum pendidikan yang berfokus pada penerapan teori multiple intelligences.',
        'Mewujudkan fasilitas pesantren berwawasan lingkungan yang aman, nyaman, sehat, bersih, dan hijau (green school) dengan pengadaan green lab, tanaman hortikultura, serta perkebunan berdasarkan metode permaculture.',
        'Mengembangkan tata kelola pesantren yang menerapkan balanced scorecard, dengan perspektif learning and growth, internal business process, finance, dan stakeholders sebagai bagian penting strategi pengembangan.',
        'Mewujudkan pola pendidikan, pengajaran, dan pengasuhan dengan suasana yang ramah anak, ramah orang tua, dan ramah guru, serta memupuk budaya saling asah, asih, dan asuh.',
        'Mengikutsertakan ustadz dan ustadzah yang berakhlak mulia, berwawasan luas, dan bijaksana, yang mengayomi seluruh santri dengan penuh dedikasi dan loyalitas berdasarkan keteladanan yang baik (uswatun hasanah).',
    ];

    /** Kata pengantar pendiri (halaman 2 profil). */
    private const GREETING = [
        '“Sesungguhnya pada penciptaan langit dan bumi, pergantian malam dan siang, bahtera yang berlayar di laut dengan muatan yang bermanfaat bagi manusia, apa yang Allah turunkan dari langit berupa air, lalu dengannya Dia menghidupkan bumi setelah mati, dan Dia menebarkan di dalamnya semua jenis hewan, dan pengisaran angin dan awan yang dikendalikan antara langit dan bumi, sungguh merupakan tanda-tanda kebesaran Allah bagi kaum yang mengerti.” (QS. Al-Baqarah: 164)',
        'Pesantren sebagai lembaga pendidikan formal Islam telah lama berperan vital dalam pembentukan karakter dan moral umat Islam di Indonesia.',
        'Namun, dalam perkembangannya, sebagian besar pesantren masih belum mengintegrasikan isu-isu lingkungan dalam kurikulum mereka. Pendidikan agama yang mengajarkan ilmu-ilmu agama dan moralitas sering kali terpisah dari pelajaran tentang tanggung jawab terhadap alam.',
        'Padahal, Islam sebagai agama yang lengkap dan sempurna memberikan pedoman yang sangat jelas mengenai pentingnya menjaga bumi sebagai amanah dari Allah.',
        "Maka dari itu, Pondok Pesantren Daar el-'Allaamah hadir menjadi bagian dalam melestarikan alam dan menjaga bumi dari kerusakan.",
    ];

    /**
     * Pengurus (halaman 9 profil): nama, jabatan, kepala jenjang, foto. Foto
     * pengasuh memakai potret yayasan yang resolusinya lebih tinggi.
     *
     * @var list<array{0: string, 1: string, 2: bool, 3: string}>
     */
    private const BOARD = [
        ['K.H. Saiful Milah, S.Pd.I', 'Pendiri dan Pengasuh Pondok', true, 'ketua-yayasan'],
        ['Kiyai Bintang Garda Nusantara, S.H', 'Pemimpin Pondok', false, 'pengurus-bintang'],
        ['Kusnandar Dodi, S.Pd.I', 'Sekretaris Pesantren', false, 'pengurus-kusnandar'],
        ['Dr. Aan Rukmana, M.M., M.A', 'Dewan Penasihat Pesantren', false, 'pengurus-aan'],
        ['M. Haikal Machfudz', 'Bendahara Pesantren', false, 'pengurus-haikal'],
        ['M. Djati Millawati Yusuf', 'Pengurus Pesantren', false, 'pengurus-djati'],
    ];

    private const SCHOOL_QUESTION = 'Apakah santri tetap bersekolah formal?';

    private const PROTOTYPE_SCHOOL_ANSWER = 'Rancangannya demikian: santri menempuh pendidikan formal di SMPIT atau SMKIT Tiara Aksara, lalu mengikuti program pesantren di luar jam sekolah.';

    private const SCHOOL_ANSWER = "Ya. Pondok Pesantren Daar el-'Allaamah saat ini membuka jenjang SMP, dengan kurikulum pesantren, nasional, dan kealaman.";

    private const FAQS = [
        'Di mana lokasi pesantren?' => self::ADDRESS.'. Luas tanah 59.843 m². Dari Tol Sentul Barat sekitar 34 km (66 menit), dari pusat Kota Bogor sekitar 29 km (56 menit).',
        'Kapan penerimaan santri dibuka?' => 'Menurut rencana pengembangan pesantren, penerimaan santri dibuka untuk tahun ajaran 2027/2028. Rencana jumlah santri: 60 (2027), 90 (2028), 120 (2029), dan 150 (2030).',
        'Sudah sampai mana persiapan pesantren?' => 'Sudah selesai: roadmap dan timeline; visi, misi, dan nilai kepesantrenan; kurikulum pendidikan; serta study visit dan program pengembangan masyarakat. Sedang berjalan: siteplan, pembangunan fasilitas umum, serta perekrutan dan pelatihan SDM. Gambar bangunan di halaman ini adalah rancangan.',
        'Bagaimana legalitas pesantren?' => 'Sudah ada NIB, pengesahan Kemenkumham, NPWP, rekomendasi MUI Kabupaten Bogor, akta notaris, dan surat keterangan domisili. Kelengkapan perizinan lainnya masih diproses.',
        'Dari mana pesantren belajar?' => 'Pengurus melakukan study visit ke Ponpes Edu Agro Wisata Cilegon, Ponpes Daar el-Qolam 3, PPIUM UIN Jakarta, Desa Penglipuran dan Green School di Bali, serta Sekolah Alam Cikeas (2024–2025). Berikutnya: Institut Pertanian Bogor dan Ponpes Al-Ittifaq Bandung.',
        'Apa arti logo pesantren?' => 'Huruf Dal dan ‘Ain adalah huruf pertama kata دار (daar) dan علامة (‘allaamah): tempat bagi orang yang sangat berilmu. Kubah melambangkan nilai-nilai ilahiyah yang menaungi pesantren; daun, kehidupan dan kelestarian alam; buku, semangat mengaji dan menuntut ilmu; bentuk keseluruhannya, ukhuwah Islamiyah dan keistiqamahan dalam pengabdian.',
    ];

    private const PROTOTYPE_FACILITIES = ['Asrama santri', 'Mushola', 'Perpustakaan', 'Unit kesehatan sekolah', 'Lapangan', 'Gazebo'];

    private const ALBUM_SLUG = 'rancangan-kawasan-pesantren';

    /**
     * Gambar rancangan (halaman 12–14 profil): berkas => alt.
     *
     * @var array<string, string>
     */
    private const SITEPLAN = [
        'pesantren-kawasan-1' => 'Rancangan kawasan pesantren dilihat dari atas',
        'pesantren-kawasan-2' => 'Rancangan kawasan pesantren dari sisi lain',
        'pesantren-masjid' => 'Rancangan masjid pesantren',
        'pesantren-gedung' => 'Rancangan gedung pendidikan pesantren',
        'pesantren-kebun' => 'Rancangan kebun, rumah kaca, saung, dan kandang',
    ];

    public function run(): void
    {
        $unit = Unit::query()->where('slug', 'pesantren')->first();

        if (! $unit instanceof Unit || $unit->getAttribute('tagline') !== self::PROTOTYPE_TAGLINE) {
            return;
        }

        DB::transaction(function () use ($unit): void {
            $this->seedProfile($unit);
            $this->seedSections($unit);
            $this->seedBoard($unit);
            $this->seedFaqs($unit);
            $this->seedPhotos($unit);
            $this->seedSiteplan($unit);
            // Fasilitas prototipe adalah milik sekolah Tiara Aksara di Tangerang.
            $unit->facilities()->detach(Facility::query()->whereIn('name', self::PROTOTYPE_FACILITIES)->pluck('id')->all());
        });

        app(PageCache::class)->bump();
    }

    private function seedProfile(Unit $unit): void
    {
        foreach (self::PROFILE as $field => [$prototype, $value]) {
            if ((string) $unit->getAttribute($field) === $prototype) {
                $unit->setAttribute($field, $value);
            }
        }

        $theme = (array) $unit->getAttribute('theme');
        $facts = (array) $unit->getAttribute('facts');
        $pillars = (array) $unit->getAttribute('pillars');

        if (($theme['brand'] ?? null) === '#164839') {
            $unit->setAttribute('theme', self::THEME);
        }

        if (($facts[0]['label'] ?? null) === 'Sistem') {
            $unit->setAttribute('facts', self::FACTS);
        }

        if (($pillars[0]['title'] ?? null) === 'Tahfidz intensif') {
            $unit->setAttribute('pillars', self::PILLARS);
        }

        $empty = [
            'vision' => self::VISION,
            'missions' => self::MISSIONS,
            'head_greeting' => implode("\n\n", self::GREETING),
        ];

        foreach ($empty as $field => $value) {
            if (blank($unit->getAttribute($field))) {
                $unit->setAttribute($field, $value);
            }
        }

        $unit->save();
    }

    /**
     * Identitas dan footer dibuat bila belum ada; teks seksi bawaan yang masih
     * menyebut Tiara Aksara diganti.
     */
    private function seedSections(Unit $unit): void
    {
        $identity = $this->section($unit, 'identitas', "Daar el-'Allaamah", 'Pondok Pesantren', 'https://www.instagram.com/daarelallaamah');

        if ($identity->getFirstMedia(MediaCollection::BLOCK_IMAGE) === null) {
            $this->attach($identity, 'logo-pesantren', MediaCollection::BLOCK_IMAGE, "Logo Pondok Pesantren Daar el-'Allaamah");
        }

        $this->section($unit, 'footer', 'Yayasan Daar El-Allaamah', self::ADDRESS);

        $sections = ContentBlock::query()->where('unit_id', $unit->getKey())->where('block_type', ContentBlock::TYPE_SECTION);

        (clone $sections)->where('label_small', 'spmb')
            ->where('title', 'Kursi Pesantren Tiara Aksara terbatas.')
            ->update(['title' => 'Kursi '.self::NAME.' terbatas.']);

        (clone $sections)->where('label_small', 'alasan')
            ->where('body', 'Nilai yang sama dengan seluruh keluarga Tiara Aksara, diterjemahkan sesuai usia jenjang ini.')
            ->update(['body' => 'Iman, ilmu, dan kepedulian pada alam, diterjemahkan dalam keseharian santri.']);
    }

    private function section(Unit $unit, string $key, string $title, string $body, ?string $link = null): ContentBlock
    {
        return ContentBlock::query()->firstOrCreate(
            ['unit_id' => $unit->getKey(), 'block_type' => ContentBlock::TYPE_SECTION, 'label_small' => $key],
            ['title' => $title, 'body' => $body, 'link_url' => $link, 'status' => PublishStatus::Published, 'sort_order' => 0],
        );
    }

    private function seedBoard(Unit $unit): void
    {
        foreach (self::BOARD as $order => [$name, $position, $leader, $photo]) {
            if (Staff::query()->where('name', $name)->exists()) {
                continue;
            }

            $staff = Staff::query()->create([
                'name' => $name,
                'position' => $position,
                'is_leader' => $leader,
                'status' => PublishStatus::Published,
                // Sesudah kepala jenjang sekolah pada daftar pimpinan beranda.
                'sort_order' => 10 + $order,
            ]);
            $staff->units()->sync([$unit->getKey()]);
            $this->attach($staff, $photo, MediaCollection::STAFF_PHOTO, $name);
        }
    }

    private function seedFaqs(Unit $unit): void
    {
        Faq::query()
            ->where('unit_id', $unit->getKey())
            ->where('question', self::SCHOOL_QUESTION)
            ->where('answer', self::PROTOTYPE_SCHOOL_ANSWER)
            ->update(['answer' => self::SCHOOL_ANSWER]);

        $order = 3;

        foreach (self::FAQS as $question => $answer) {
            Faq::query()->firstOrCreate(
                ['unit_id' => $unit->getKey(), 'question' => $question],
                ['answer' => $answer, 'status' => PublishStatus::Published, 'sort_order' => $order++],
            );
        }
    }

    private function seedPhotos(Unit $unit): void
    {
        $photos = [
            MediaCollection::UNIT_HERO2 => ['pesantren-masjid', 'Rancangan masjid Pondok Pesantren'],
            MediaCollection::UNIT_HERO3 => ['pesantren-gedung', 'Rancangan gedung pendidikan Pondok Pesantren'],
        ];

        foreach ($photos as $collection => [$key, $alt]) {
            if ($unit->getFirstMedia($collection) === null) {
                $this->attach($unit, $key, $collection, $alt." Daar el-'Allaamah");
            }
        }
    }

    private function seedSiteplan(Unit $unit): void
    {
        if (Album::query()->where('slug', self::ALBUM_SLUG)->exists()) {
            return;
        }

        // `slug` diisi di sini: DatabaseSeeder mematikan event model.
        $album = Album::query()->create([
            'unit_id' => $unit->getKey(),
            'slug' => self::ALBUM_SLUG,
            'title' => 'Rancangan Kawasan Pesantren',
            'description' => 'Gambar rancangan (siteplan) dari profil pesantren, bukan foto bangunan yang sudah berdiri.',
            'category' => 'lainnya',
            'event_date' => '2025-03-24',
            'status' => PublishStatus::Published,
        ]);

        foreach (self::SITEPLAN as $key => $alt) {
            $this->attach($album, $key, MediaCollection::ALBUM_GALLERY, $alt);
        }
    }
}
