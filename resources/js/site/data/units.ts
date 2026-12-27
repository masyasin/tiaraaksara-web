import type { Section, Sections, Unit, UnitId } from '@/types/page-data';

// Fixture untuk Vitest: isinya sama dengan yang ditanam seeder. Di situs, data
// datang dari `window.__PAGE_DATA__.units` dengan bentuk yang sama.
// `spmb` memakai status "open" seragam untuk fixture; nilai sungguhan
// berasal dari `units.spmb_status`/`spmb_period_label` (04 §5.1) di T-025.
const SPMB_OPEN = { status: 'open', periodLabel: 'SPMB 2027/2028' } as const;
// Foto unit datang dari media library; fixture tidak punya.
const NO_IMAGES = { model: null, hero2: null, hero3: null };

const seksi = (title: string, lead = ''): Section => ({ title, lead, image: null, hidden: false });

/** Teks halaman jenjang seperti yang ditanam PortalContentSeeder. */
const sectionsFor = ({ id, short, name }: { id: UnitId; short: string; name: string }): Sections => ({
    alasan: seksi(`Yang Kami Jaga di ${short}`, 'Nilai yang sama dengan seluruh keluarga Tiara Aksara, diterjemahkan sesuai usia jenjang ini.'),
    kurikulum: id === 'smkit'
        ? seksi('Empat Kompetensi Keahlian', 'Didukung 15 perusahaan mitra untuk kunjungan industri dan praktik kerja.')
        : seksi(`Belajar di ${short}`, 'Program utama yang dijalani siswa setiap pekan.'),
    keseharian: seksi(`Pengantar jadwal harian ${short}`,'Ritme yang menyeimbangkan ibadah, belajar, dan waktu untuk tumbuh.\n\nJadwal contoh; jadwal resmi dapat berbeda per kelas.'),
    faq: seksi('Yang Sering Ditanyakan', 'Belum menemukan jawabannya? Tim SPMB siap membantu, {jam}.'),
    spmb: seksi(`Kursi ${name} terbatas.`, 'Tim kami siap membantu dari konsultasi sampai kunjungan sekolah.'),
    berita: seksi(`Kabar ${short}`),
});

const fixtureUnits: Omit<Unit, 'sections'>[] = [
    {
        id: 'tkq',
        path: 'tkq',
        short: 'TKQ',
        name: 'TKQ Tiara Aksara',
        full: "Taman Kanak-Kanak Al-Qur'an",
        arabic: 'رَوْضَةُ الْقُرْآن',
        age: 'Usia 4 – 6 tahun',
        tagline: "Mengenal Al-Qur'an sejak langkah pertama",
        intro: "Di TKQ, anak mengenal huruf hijaiyah, doa harian, dan adab dengan cara yang hangat dan menyenangkan, sebagai fondasi cinta Al-Qur'an seumur hidup.",
        facts: [
            { k: 'Jenjang', v: 'Taman kanak-kanak' },
            { k: 'Usia', v: '4 – 6 tahun' },
            { k: 'Fokus', v: "Al-Qur'an & adab" },
            { k: 'Pendekatan', v: 'Bermain sambil belajar' },
        ],
        pillars: [
            { t: 'Tilawah ceria', d: 'Huruf hijaiyah dan bacaan pendek dikenalkan lewat lagu, gerak, dan cerita.' },
            { t: 'Hafalan surat pendek', d: "Juz 'Amma dan doa harian diulang setiap hari dengan sabar." },
            { t: 'Adab & akhlak', d: 'Antre, berbagi, salam, dan berterima kasih menjadi kebiasaan.' },
            { t: 'Siap ke SD', d: 'Pra-membaca, pra-menulis, dan berhitung dasar tanpa paksaan.' },
        ],
        programTitle: 'Program pembelajaran',
        programs: [
            { t: 'Pengenalan hijaiyah', d: 'Mengenal bentuk dan bunyi huruf melalui kartu, lagu, dan permainan.', tags: ['Tilawah'] },
            { t: 'Hafalan & doa harian', d: 'Surat pendek, doa sebelum dan sesudah kegiatan, serta dzikir pagi.', tags: ['Tahfidz'] },
            { t: 'Sentra main', d: 'Sentra balok, seni, dan bahan alam untuk melatih motorik dan imajinasi.', tags: ['Kreativitas'] },
            { t: 'Praktik ibadah', d: 'Wudhu dan gerakan shalat dikenalkan dengan contoh langsung.', tags: ['Keagamaan'] },
        ],
        dayTitle: 'Sehari di TKQ',
        day: [
            { time: '07.15', t: 'Penyambutan dan salam pagi' },
            { time: '07.30', t: 'Dzikir pagi dan doa bersama' },
            { time: '08.00', t: 'Tilawah dan hafalan surat pendek' },
            { time: '09.00', t: 'Sentra main dan kreativitas' },
            { time: '10.00', t: 'Makan bekal bersama' },
            { time: '10.30', t: 'Cerita nabi dan penutup' },
        ],
        facilities: ['Ruang kelas', 'Taman bermain', 'Mushola', 'Perpustakaan', 'Unit kesehatan sekolah'],
        faq: [
            { q: 'Apakah anak harus sudah bisa membaca?', a: 'Tidak. TKQ justru menjadi tempat anak mengenal huruf hijaiyah dan huruf latin secara bertahap, sesuai kesiapan masing-masing.' },
            { q: 'Apa beda TKQ dengan TKIT?', a: "Keduanya taman kanak-kanak Islam. TKQ memberi porsi lebih besar pada pengenalan Al-Qur'an, sedangkan TKIT memadukan kurikulum nasional dengan Multiple Intelligence." },
            { q: 'Bagaimana cara mendaftar?', a: 'Daftar online melalui portal SPMB atau aplikasi Tiara Aksara Mobile, atau hubungi tim SPMB lewat WhatsApp untuk dibantu.' },
        ],
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '14 107 99', deep: '7 62 58', accent: '242 184 75', soft: '236 245 242', brandDark: '81 148 143', softDark: '20 39 37' },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
    {
        id: 'tkit',
        path: 'tk',
        short: 'TKIT',
        name: 'TKIT Tiara Aksara',
        full: 'Taman Kanak-Kanak Islam Terpadu',
        arabic: 'رَوْضَةُ الْأَطْفَال',
        age: 'Usia 4 – 6 tahun',
        tagline: 'Belajar lewat gerak, warna, dan tawa',
        intro: 'TKIT Tiara Aksara merayakan cara unik setiap anak belajar. Dengan pendekatan Multiple Intelligence, anak tumbuh percaya diri, mandiri, dan dekat dengan nilai Islam.',
        facts: [
            { k: 'Jenjang', v: 'Taman kanak-kanak' },
            { k: 'Usia', v: '4 – 6 tahun' },
            { k: 'Pendekatan', v: 'Multiple Intelligence' },
            { k: 'Suasana', v: 'Ramah anak' },
        ],
        pillars: [
            { t: 'Multiple Intelligence', d: 'Kecerdasan musikal, kinestetik, logis, hingga interpersonal sama-sama dihargai.' },
            { t: 'Kamis Ceria', d: 'Belajar aktif lewat gerak dan permainan yang dinanti anak setiap pekan.' },
            { t: 'Karakter Islami', d: 'Doa, adab, dan hafalan pendek tertanam lewat rutinitas yang hangat.' },
            { t: 'Bunda guru penyayang', d: 'Pendampingan dekat agar anak merasa aman dan berani mencoba.' },
        ],
        programTitle: 'Program pembelajaran',
        programs: [
            { t: 'Kamis Ceria', d: 'Senam, permainan tradisional, dan eksplorasi gerak untuk motorik kasar.', tags: ['Kinestetik'] },
            { t: 'Cooking class & Market Day', d: 'Anak belajar berhitung, berbagi, dan bertransaksi sederhana.', tags: ['Kreativitas'] },
            { t: 'Tahsin & hafalan', d: 'Surat pendek, doa harian, dan pengenalan hijaiyah setiap pagi.', tags: ['Keagamaan'] },
            { t: 'Outing class', d: 'Field trip ke tempat edukatif untuk belajar langsung dari dunia nyata.', tags: ['Luar ruang'] },
        ],
        dayTitle: 'Sehari di TKIT',
        day: [
            { time: '07.15', t: 'Penyambutan, cek suasana hati' },
            { time: '07.30', t: 'Senam pagi dan doa' },
            { time: '08.00', t: 'Hafalan surat pendek' },
            { time: '08.30', t: 'Kegiatan inti sesuai tema' },
            { time: '09.45', t: 'Bekal sehat bersama' },
            { time: '10.15', t: 'Main bebas dan refleksi' },
        ],
        facilities: ['Ruang kelas', 'Taman bermain', 'Kolam renang', 'Mushola', 'Perpustakaan'],
        faq: [
            { q: 'Apa itu pendekatan Multiple Intelligence?', a: 'Setiap anak punya kekuatan berbeda: ada yang belajar lewat musik, gerak, gambar, atau angka. Guru merancang kegiatan agar semua kekuatan itu terasah.' },
            { q: 'Apakah ada kegiatan berenang?', a: 'Tiara Aksara memiliki kolam renang. Jadwal kegiatan untuk TK dapat ditanyakan langsung ke tim SPMB.' },
            { q: 'Bagaimana komunikasi dengan orang tua?', a: 'Guru berkomunikasi rutin dengan wali murid mengenai perkembangan anak. Detail kanal komunikasi disampaikan saat daftar ulang.' },
        ],
        // TKIT: brand #D6563A hanya 4,0:1 di putih; teks kecil & tombol memakai
        // accentText #C54F35 (197 79 53) → 4,6:1 (07 §2.3).
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '214 86 58', deep: '122 42 27', accent: '246 196 69', soft: '252 238 230', brandDark: '217 100 74', softDark: '42 26 21', accentText: '197 79 53' },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
    {
        id: 'sdit',
        path: 'sd',
        short: 'SDIT',
        name: 'SDIT Tiara Aksara',
        full: 'Sekolah Dasar Islam Terpadu',
        arabic: 'الْمَدْرَسَةُ الْاِبْتِدَائِيَّة',
        age: 'Kelas 1 – 6',
        tagline: 'Cerdas, berkarakter, dan penuh potensi',
        intro: 'SDIT Tiara Aksara menumbuhkan rasa ingin tahu dan kebiasaan baik di masa emas sekolah dasar, dengan kurikulum nasional terbaru yang terpadu dengan nilai Islam dan tahfidz.',
        facts: [
            { k: 'Jenjang', v: 'Sekolah dasar' },
            { k: 'Kelas', v: '1 – 6' },
            { k: 'Kurikulum', v: 'Nasional + Islam terpadu' },
            { k: 'Akreditasi', v: 'A' },
        ],
        pillars: [
            { t: 'Akademik kuat', d: 'Literasi, numerasi, dan sains diajarkan lewat proyek dan praktik.' },
            { t: 'Tahfidz bertahap', d: 'Target hafalan disesuaikan kemampuan setiap anak, dengan munaqosyah berkala.' },
            { t: 'Karakter & ibadah', d: 'Shalat dhuha, shalat berjamaah, dan adab harian menjadi budaya kelas.' },
            { t: 'Ekstrakurikuler luas', d: 'Pramuka, silat, hadroh, olahraga, hingga renang.' },
        ],
        programTitle: 'Program unggulan',
        programs: [
            { t: 'Tahfidz & munaqosyah', d: 'Ujian hafalan berkala untuk menguatkan hafalan dan rasa percaya diri.', tags: ['Keagamaan'] },
            { t: 'Pembelajaran berbasis proyek', d: 'Siswa meneliti, membuat, dan mempresentasikan karya sesuai tema.', tags: ['Akademik'] },
            { t: 'Kesehatan siswa', d: 'Pemeriksaan dan imunisasi bersama Puskesmas Sangiang Jaya (BIAS).', tags: ['Kesejahteraan'] },
            { t: 'Outing class & study tour', d: 'Belajar langsung di museum, alam, dan tempat kerja.', tags: ['Luar ruang'] },
        ],
        dayTitle: 'Sehari di SDIT',
        day: [
            { time: '06.45', t: 'Penyambutan dan literasi pagi' },
            { time: '07.15', t: 'Shalat dhuha dan murajaah' },
            { time: '07.45', t: 'Pembelajaran inti' },
            { time: '10.00', t: 'Istirahat dan makan bersama' },
            { time: '12.00', t: 'Shalat dzuhur berjamaah' },
            { time: '13.00', t: 'Ekstrakurikuler atau tahfidz' },
        ],
        facilities: ['Ruang kelas', 'Laboratorium', 'Perpustakaan', 'Kolam renang', 'Lapangan', 'Mushola'],
        faq: [
            { q: 'Berapa target hafalan siswa SDIT?', a: 'Target disesuaikan kemampuan setiap anak dan dievaluasi lewat munaqosyah. Rincian target per kelas dijelaskan oleh tim SPMB.' },
            { q: 'Apakah ada tes masuk?', a: 'Informasi tahapan seleksi, termasuk observasi calon siswa, tersedia di brosur SPMB dan dapat ditanyakan lewat WhatsApp.' },
            { q: 'Apakah lulusan TK lain bisa mendaftar?', a: 'Bisa. SDIT menerima calon siswa dari TK mana pun.' },
        ],
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '29 95 168', deep: '14 45 86', accent: '62 174 106', soft: '234 241 250', brandDark: '92 140 192', softDark: '20 30 43' },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
    {
        id: 'smpit',
        path: 'smp',
        short: 'SMPIT',
        name: 'SMPIT Tiara Aksara',
        full: 'Sekolah Menengah Pertama Islam Terpadu',
        arabic: 'الْمَدْرَسَةُ الْمُتَوَسِّطَة',
        age: 'Kelas 7 – 9',
        tagline: 'Remaja berilmu, berani memimpin',
        intro: "Masa SMP adalah masa mencari jati diri. SMPIT Tiara Aksara membimbing remaja untuk berprestasi akademik, menjaga hafalan Al-Qur'an, dan belajar memimpin sejak dini.",
        facts: [
            { k: 'Jenjang', v: 'Sekolah menengah pertama' },
            { k: 'Kelas', v: '7 – 9' },
            { k: 'Kurikulum', v: 'Nasional + Islam terpadu' },
            { k: 'Kepemimpinan', v: 'OSIS & Rohis' },
        ],
        pillars: [
            { t: 'Akademik & hafalan', d: 'Pelajaran akademik berjalan seiring program tahfidz yang terjaga.' },
            { t: 'Kepemimpinan', d: 'Debat terbuka dan pemilu OSIS melatih siswa berdemokrasi dengan santun.' },
            { t: 'Bimbingan konseling', d: 'Pendampingan masa remaja oleh guru BK yang dekat dengan siswa.' },
            { t: 'Prestasi & minat', d: 'Paskibra, PMR, silat, olahraga, dan seni sebagai ruang berkembang.' },
        ],
        programTitle: 'Program unggulan',
        programs: [
            { t: 'Tahfidz terstruktur', d: 'Setoran dan murajaah terjadwal dengan evaluasi melalui munaqosyah.', tags: ['Keagamaan'] },
            { t: 'OSIS & Rohis', d: 'Organisasi siswa sebagai sekolah kepemimpinan dan dakwah.', tags: ['Kepemimpinan'] },
            { t: 'Sains & laboratorium', d: 'Praktikum untuk memahami konsep, bukan sekadar menghafal.', tags: ['Akademik'] },
            { t: 'Study tour', d: 'Perjalanan belajar ke kampus, museum, dan pusat industri.', tags: ['Luar ruang'] },
        ],
        dayTitle: 'Sehari di SMPIT',
        day: [
            { time: '06.45', t: 'Tadarus dan shalat dhuha' },
            { time: '07.30', t: 'Pembelajaran inti sesi pertama' },
            { time: '09.45', t: 'Istirahat' },
            { time: '10.00', t: 'Pembelajaran inti sesi kedua' },
            { time: '12.00', t: 'Shalat dzuhur berjamaah' },
            { time: '13.00', t: 'Tahfidz, OSIS, atau ekstrakurikuler' },
        ],
        facilities: ['Laboratorium', 'Perpustakaan', 'Ruang bimbingan konseling', 'Lapangan', 'Mushola', 'Bank Mini & Tiara Mart'],
        faq: [
            { q: 'Bagaimana sekolah mendampingi masa remaja?', a: 'Guru BK dan wali kelas mendampingi siswa secara personal, dan sekolah menjaga komunikasi rutin dengan orang tua.' },
            { q: 'Apakah ada program tahfidz?', a: 'Ada. Tahfidz menjadi bagian dari program keagamaan sekaligus ekstrakurikuler, dievaluasi melalui munaqosyah.' },
            { q: 'Bisakah melanjutkan ke SMK Tiara Aksara?', a: 'Bisa. Lulusan SMPIT dapat melanjutkan ke SMK Tiara Aksara atau sekolah lain pilihan keluarga.' },
        ],
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '123 30 51', deep: '62 12 25', accent: '205 168 86', soft: '248 236 238', brandDark: '176 120 133', softDark: '36 22 26' },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
    {
        id: 'smkit',
        path: 'smk',
        short: 'SMKIT',
        name: 'SMKIT Tiara Aksara',
        full: 'Sekolah Menengah Kejuruan Islam Terpadu',
        arabic: 'الْمَدْرَسَةُ الْمِهَنِيَّة',
        age: 'Kelas 10 – 12',
        tagline: 'Siap kerja, siap kuliah, tetap berakhlak',
        intro: 'SMKIT Tiara Aksara membekali siswa dengan keahlian yang dibutuhkan industri, didukung 15 MoU perusahaan mitra, tanpa melepaskan pembiasaan ibadah dan akhlak mulia.',
        facts: [
            { k: 'Jenjang', v: 'Sekolah menengah kejuruan' },
            { k: 'Kelas', v: '10 – 12' },
            { k: 'Kompetensi', v: '4 keahlian' },
            { k: 'Mitra industri', v: '15 MoU' },
        ],
        pillars: [
            { t: 'Kurikulum industri', d: 'Materi praktik diselaraskan dengan kebutuhan dunia usaha dan industri.' },
            { t: 'Kunjungan & prakerin', d: 'Kunjungan industri dan praktik kerja di perusahaan mitra.' },
            { t: 'Jalan ke kampus', d: 'Pendampingan menuju perguruan tinggi, termasuk informasi beasiswa.' },
            { t: 'Bank Mini & Tiara Mart', d: 'Unit usaha sekolah sebagai tempat praktik langsung.' },
        ],
        programTitle: 'Kompetensi keahlian',
        programs: [
            { t: 'Desain Komunikasi Visual', d: 'Desain grafis, ilustrasi, fotografi, dan konten digital.', tags: ['DKV'] },
            { t: 'Manajemen Perkantoran', d: 'Administrasi, kearsipan digital, dan layanan perkantoran modern.', tags: ['MP'] },
            { t: 'Akuntansi', d: 'Pembukuan, perpajakan dasar, dan aplikasi akuntansi.', tags: ['AK'] },
            { t: 'Teknik Jaringan Komputer', d: 'Instalasi jaringan, server, dan dukungan teknis TI.', tags: ['TKJ'] },
        ],
        dayTitle: 'Sehari di SMKIT',
        day: [
            { time: '06.45', t: 'Tadarus dan shalat dhuha' },
            { time: '07.30', t: 'Mata pelajaran umum' },
            { time: '09.45', t: 'Istirahat' },
            { time: '10.00', t: 'Praktik kompetensi keahlian' },
            { time: '12.00', t: 'Shalat dzuhur berjamaah' },
            { time: '13.00', t: 'Proyek, ekstrakurikuler, atau kelas industri' },
        ],
        facilities: ['Laboratorium', 'Bank Mini & Tiara Mart', 'Perpustakaan', 'Ruang bimbingan konseling', 'Lapangan', 'Mushola'],
        faq: [
            { q: 'Jurusan apa saja yang tersedia?', a: 'Empat kompetensi keahlian: Desain Komunikasi Visual, Manajemen Perkantoran, Akuntansi, dan Teknik Jaringan Komputer.' },
            { q: 'Apakah ada praktik kerja di perusahaan?', a: 'Ya. Sekolah memiliki 15 MoU dengan perusahaan mitra untuk kunjungan industri dan praktik kerja.' },
            { q: 'Apakah lulusan bisa kuliah?', a: 'Bisa. Sekolah mendampingi siswa yang ingin melanjutkan ke perguruan tinggi, termasuk informasi beasiswa.' },
        ],
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '26 74 96', deep: '13 32 44', accent: '38 190 178', soft: '233 241 244', brandDark: '113 143 156', softDark: '20 33 42' },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
    {
        id: 'pesantren',
        path: 'daarel-allaamah',
        affiliated: true,
        short: 'Pesantren',
        name: 'Pesantren Tiara Aksara',
        full: 'Pondok Pesantren Tiara Aksara',
        arabic: 'مَعْهَدُ تِيَارَا أَكْسَارَا',
        age: 'Santri jenjang SMP & SMK',
        tagline: "Hidup bersama Al-Qur'an, siang dan malam",
        intro: "Pesantren Tiara Aksara menghadirkan kehidupan berasrama yang berpusat pada Al-Qur'an, kitab, dan kemandirian, sambil santri tetap menempuh pendidikan formal di lingkungan Tiara Aksara.",
        facts: [
            { k: 'Sistem', v: 'Berasrama (boarding)' },
            { k: 'Santri', v: 'Putra & putri, terpisah' },
            { k: 'Fokus', v: 'Tahfidz & dirasah Islamiyah' },
            { k: 'Pendidikan formal', v: 'SMPIT / SMKIT' },
        ],
        pillars: [
            { t: 'Tahfidz intensif', d: "Setoran harian ba'da subuh dan ba'da maghrib dengan musyrif pendamping." },
            { t: 'Dirasah Islamiyah', d: 'Fiqih, aqidah, hadits, dan sirah dari kitab-kitab dasar pesantren.' },
            { t: 'Bahasa Arab & Inggris', d: 'Lingkungan berbahasa untuk melatih percakapan sehari-hari.' },
            { t: 'Kemandirian', d: 'Santri mengatur waktu, kebersihan, dan tanggung jawab pribadi.' },
        ],
        programTitle: 'Program pesantren',
        programs: [
            { t: 'Halaqah tahfidz', d: 'Kelompok kecil dengan target hafalan bertahap dan murajaah terjadwal.', tags: ["Al-Qur'an"] },
            { t: 'Kajian kitab', d: 'Pengajian kitab dasar setelah shalat berjamaah bersama ustadz.', tags: ['Dirasah'] },
            { t: 'Muhadharah', d: 'Latihan pidato tiga bahasa untuk menumbuhkan keberanian berdakwah.', tags: ['Dakwah'] },
            { t: 'Qiyamul lail', d: 'Pembiasaan shalat malam dan muhasabah diri.', tags: ['Ruhiyah'] },
        ],
        dayTitle: 'Sehari di pesantren',
        day: [
            { time: '03.45', t: 'Qiyamul lail dan persiapan subuh' },
            { time: '04.30', t: 'Shalat subuh dan setoran hafalan' },
            { time: '06.45', t: 'Sekolah formal' },
            { time: '15.30', t: 'Shalat ashar dan kajian kitab' },
            { time: '18.00', t: 'Maghrib, setoran, dan murajaah' },
            { time: '21.30', t: 'Istirahat malam' },
        ],
        facilities: ['Asrama santri', 'Mushola', 'Perpustakaan', 'Unit kesehatan sekolah', 'Lapangan', 'Gazebo'],
        faq: [
            { q: 'Apakah santri tetap bersekolah formal?', a: 'Rancangannya demikian: santri menempuh pendidikan formal di SMPIT atau SMKIT Tiara Aksara, lalu mengikuti program pesantren di luar jam sekolah.' },
            { q: 'Kapan orang tua dapat menjenguk?', a: 'Jadwal kunjungan dan perpulangan akan diumumkan dalam brosur pesantren. Silakan hubungi tim SPMB untuk informasi terbaru.' },
            { q: 'Bagaimana pendaftarannya?', a: 'Hubungi tim SPMB melalui WhatsApp untuk informasi kuota, biaya, dan jadwal seleksi santri.' },
        ],
        theme: { paper: '255 255 255', ink: '18 41 64',brand: '22 72 57', deep: '7 30 24', accent: '212 175 95', soft: '236 242 238', brandDark: '111 142 132', softDark: '20 34 29', night: true },
        spmb: SPMB_OPEN,
        images: NO_IMAGES,
    },
];

export const units: Unit[] = (typeof window !== 'undefined' && window.__PAGE_DATA__?.units) || fixtureUnits.map((u) => ({ ...u, sections: sectionsFor(u) }));

/** Jenjang milik yayasan; `affiliates` bernaung di yayasan lain (config `tiara.units`). */
export const ownUnits = units.filter((u) => !u.affiliated);
export const affiliates = units.filter((u) => u.affiliated);

export const unitById = Object.fromEntries(units.map((u) => [u.id, u])) as Record<UnitId, Unit>;
export const isUnitId = (s: string): s is UnitId => s in unitById;
