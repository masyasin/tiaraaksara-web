import type { Partner, Section, SiteData } from '@/types/page-data';

const seksi = (title: string, lead = ''): Section => ({ title, lead, image: null, hidden: false });
const mitra = (names: string[]): Partner[] => names.map((name) => ({ name, image: null, url: '' }));

// Fixture untuk Vitest: isinya sama dengan yang ditanam PrototypeContentSeeder
// dan PortalContentSeeder. Di situs, data datang dari
// `window.__PAGE_DATA__.site` dengan bentuk yang sama.
const fixtureSite: SiteData = {
    sections: {
        identitas: seksi('Tiara Aksara', 'Sekolah Islam di Kota Tangerang'),
        angka: seksi('Tiara Aksara dalam Angka', 'tahun mendidik,\nberawal dari sebuah TPA'),
        jenjang: seksi('Enam Pintu, Satu Keluarga', 'Setiap jenjang punya situsnya sendiri. Pilih pintu anak Anda untuk melihat program, keseharian, dan cara mendaftar.'),
        'kepala-sekolah': seksi('Dipimpin Guru-Guru Terbaik', 'Kepala sekolah di tiap jenjang, mendampingi langsung keseharian belajar anak Anda.'),
        sambutan: seksi('Berawal dari Sebuah TPA Kecil di Kampung Gebang', "Pada 25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur'an sederhana. Rintisan itu kini tumbuh menjadi Yayasan Lembaga Islam Tiara Aksara dengan enam jenjang pendidikan.\n\nTiara Aksara berarti mahkota ilmu: harapan agar ilmu menjadi kemuliaan yang dikenakan setiap anak sepanjang hidupnya.\n\n“Melahirkan generasi yang berilmu, beriman, dan berakhlak mulia.”"),
        alasan: seksi('Sepuluh Alasan Keluarga Memilih Kami', 'Yang paling sering disebut orang tua, dari mutu akademik hingga pembiasaan ibadah.'),
        kurikulum: seksi('Kurikulum & Program Pembelajaran', 'Memadukan kurikulum nasional dengan nilai keislaman, didukung program akademik dan program khusus di setiap jenjang.'),
        fasilitas: seksi('Tempat Anak Betah', 'Geser untuk melihat fasilitas. Juga tersedia ruang kelas ber-AC dan ruang bimbingan konseling.'),
        prestasi: seksi('Prestasi Terbaru', 'Capaian terbaru siswa dan sekolah Tiara Aksara.'),
        galeri: seksi('Hari-Hari yang Penuh Makna', 'Ibadah, seni, organisasi, dan belajar di luar kelas berjalan di semua jenjang, disesuaikan dengan usia.'),
        video: seksi('Jejak Digital di Tiara Aksara', 'Rekaman keseharian, acara, dan karya siswa di kanal YouTube resmi kami.'),
        testimoni: seksi('Kata Keluarga Tiara Aksara'),
        berita: seksi('Kabar Sekolah'),
        agenda: seksi('Agenda Terdekat'),
        'alumni-ptn': seksi('Jejak Alumni di PTN Favorit', 'Lulusan Tiara Aksara melanjutkan ke berbagai perguruan tinggi negeri.'),
        'mitra-industri': seksi('Kerja Sama Industri SMKIT', 'Mitra perusahaan untuk kunjungan industri, praktik kerja, dan penyaluran lulusan SMKIT.'),
        'mitra-strategis': seksi('Kemitraan Strategis Tiara Aksara', 'Perusahaan dan institusi yang mendukung program pendidikan Tiara Aksara.'),
        faq: seksi('Yang Sering Ditanyakan', 'Pertanyaan umum seputar Tiara Aksara dan SPMB.'),
        ambulans: seksi('Ambulans Gratis untuk Keluarga dan Warga Sekitar', 'Tiara Aksara selalu berkomitmen menebar kebaikan dan kepedulian. Melalui program ambulans gratis, kami siap melayani murid, wali murid, dewan guru, serta masyarakat sekitar — wujud nyata nilai Islami yang mengajarkan berbagi, tolong-menolong, dan membantu sesama.'),
        spmb: seksi('Informasi SPMB', 'Penerimaan murid baru Tiara Aksara untuk TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren. Panitia siap membantu dari konsultasi sampai kunjungan sekolah.'),
        footer: seksi('Tiara Aksara', 'Sekolah Islam ramah anak berbasis Multiple Intelligence di Kota Tangerang, sejak 1997.'),
    },
    ribbon: ["Tahfidz Al-Qur'an", 'Multiple Intelligence', 'Terakreditasi A', 'Pembiasaan Ibadah', 'Kelas Industri', 'Ramah Anak', 'Kolam Renang', 'Sejak 1997'],
    curriculum: [
        { t: 'Kurikulum Nasional', d: 'Capaian pembelajaran resmi tiap jenjang, dipadukan literasi, numerasi, dan keterampilan abad ke-21.' },
        { t: 'Kurikulum Khas Islami', d: 'Pelajaran diniyah — akidah, fikih, sirah, dan bahasa Arab — di setiap jenjang.' },
        { t: 'Program Akademik', d: 'Mata pelajaran inti dengan metode belajar aktif untuk kreativitas dan berpikir kritis.' },
        { t: 'Program Khusus', d: 'Bimbingan belajar tambahan, remedial, pengembangan minat bakat, hingga persiapan karier siswa SMKIT.' },
    ],
    videos: [
        { id: 'ONrVLuG27os', title: 'Highlight wisuda Yayasan Lembaga Islam Tiara Aksara 2024', image: null },
        { id: 'QX0i0Gb1c4Y', title: 'Podcast T.A.L.K — Hari Guru Nasional', image: null },
        { id: 'jCwCxuzmw1Y', title: 'Teaser program spesial Ramadhan Tiara Aksara', image: null },
        { id: 'WFuIJHF7EL4', title: 'Latihan dasar kepemimpinan & sertijab OSIS SMKIT', image: null },
        { id: 'dgnywbTYMDM', title: 'Orasi & puisi memperingati Sumpah Pemuda', image: null },
        { id: 'SxxIgGlxeRQ', title: 'Sketsa Ramadhan: latihan puasa untuk anak-anak', image: null },
        { id: 'PKDQvisBpR4', title: 'Podcast: mengapa buku penting untuk anak?', image: null },
        { id: 'PQOlqRs-7Mg', title: 'Leadership starts here', image: null },
        { id: '5QpVhVxYpB8', title: 'Bersholawat bersama Alma Esbeye di Maulid Nabi Muhammad SAW', image: null },
    ],
    partners: {
        ptn: mitra(['Perguruan tinggi negeri 1', 'Perguruan tinggi negeri 2', 'UIN Raden Mas Said Surakarta', 'UIN Prof. KH. Saifuddin Zuhri', 'UIN Raden Intan Lampung', 'Universitas Jember']),
        industri: mitra(['OPPO', 'Sosro', 'Mayora', 'Alfamart', 'Anteraja', 'Indomaret', 'PrimaFood', 'Alfamidi']),
        strategis: mitra(['Mitra Cerdas Nusantara', 'Bank Mandiri', 'Indogrosir', 'Penerbit Erlangga']),
    },
    leaders: [
        { name: 'Lisnawati, S.Pd.I', position: 'Kepala TKQ & TKIT Tiara Aksara', units: ['tkq', 'tkit'], image: null },
        { name: 'Fitria Rachmawati, S.P., S.Pd', position: 'Kepala SDIT Tiara Aksara', units: ['sdit'], image: null },
        { name: 'Sukma Sanjaya, S.Kom', position: 'Kepala SMPIT Tiara Aksara', units: ['smpit'], image: null },
        { name: 'H. Sayuti, S.Pd., M.Si', position: 'Kepala SMK Tiara Aksara', units: ['smkit'], image: null },
    ],
    chairman: { name: 'H. Saiful Milah, S.Pd.I', position: 'Ketua Yayasan', units: [], image: null },
    sambutanPhotos: [],
    achievements: [],
    gallery: [],
    events: [],
    downloads: [{ title: 'Brosur dan biaya', period: '', url: 'https://tiaraaksara.sch.id/ppdb/', unit: null }],
    pages: [{ slug: 'ambulans', title: 'Ambulans Gratis' }],
    nav: { profil: false, fasilitas: true, galeri: false },
    rootDomain: 'tiaraaksara.sch.id',
    contact: {
        yayasan: 'Yayasan Lembaga Islam Tiara Aksara',
        address: 'Jl. H. Aning No.17 RT.001/RW.003, Kel. Sangiang Jaya, Kec. Periuk, Kota Tangerang, Banten',
        phone: '0812 8410 5330',
        whatsapp: '6281287814227',
        whatsappLabel: '0812 8781 4227',
        email: 'admin@tiaraaksara.sch.id',
        hours: 'Senin – Jumat, 07.00 – 14.00 WIB',
        brochure: 'https://tiaraaksara.sch.id/ppdb/',
        maps: 'https://maps.google.com/?q=Jl.+H.+Aning+No.17+Sangiang+Jaya+Periuk+Tangerang',
        socials: [
            { label: 'Instagram', href: 'https://www.instagram.com/tiaraaksara' },
            { label: 'YouTube', href: 'https://www.youtube.com/@SekolahIslamTiaraAksara' },
            { label: 'TikTok', href: 'https://www.tiktok.com/@sekolahislam_tiaraaksara' },
            { label: 'Facebook', href: 'https://www.facebook.com/share/1CNPTzfxZx/' },
        ],
        appUrl: '',
        appIosUrl: '',
    },
    portalTheme: {
        paper: '255 255 255',
        ink: '18 41 64',
        brand: '7 100 176',
        deep: '7 75 131',
        accent: '38 149 242',
        soft: '226 241 253',
        brandDark: '110 190 251',
        softDark: '16 38 55',
    },
    stats: [
        { value: 1039, suffix: '', label: 'Siswa aktif' },
        { value: 96, suffix: '', label: 'Guru & tenaga kependidikan' },
        { value: 576, suffix: '+', label: 'Alumni' },
        { value: 15, suffix: '', label: 'MoU perusahaan mitra' },
    ],
    reasons: [
        { t: 'Didampingi konsultan pendidikan', d: 'Program sekolah dirancang bersama konsultan agar mutu terjaga di setiap jenjang.' },
        { t: 'Terakreditasi A', d: 'Mutu layanan pendidikan yang telah diakui secara resmi.' },
        { t: 'Guru kompeten', d: 'Pendidik yang sabar, tulus, dan terus belajar.' },
        { t: 'Program unggulan', d: 'Tahfidz, Multiple Intelligence, hingga kelas industri.' },
        { t: 'Lokasi strategis', d: 'Mudah dijangkau di Periuk, Kota Tangerang.' },
        { t: 'Lingkungan bersih & nyaman', d: 'Ruang belajar yang tertata, hijau, dan ramah anak.' },
        { t: 'Fasilitas modern & lengkap', d: 'Dari laboratorium hingga kolam renang.' },
        { t: 'Ekstrakurikuler beragam', d: 'Pramuka, silat, hadroh, paskibra, dan lainnya.' },
        { t: 'Pembiasaan ibadah', d: 'Ibadah wajib dan sunnah menjadi kebiasaan harian.' },
        { t: 'Kurikulum terbaru', d: 'Kurikulum nasional terkini yang dipadukan nilai Islam.' },
    ],
    programs: [
        { t: 'Keagamaan', items: ['Pembiasaan ibadah harian', 'Tahsin & tahfidz Al-Qur\'an', 'Menulis Al-Qur\'an'], image: null },
        { t: 'Kreativitas seni', items: ['Cooking class', 'Tari & menggambar', 'Melukis', 'Market Day'], image: null },
        { t: 'Ekstrakurikuler', items: ['Pramuka & Paskibra', 'Pencak silat', 'Hadroh & Rohis', 'Olahraga & PMR'], image: null },
        { t: 'Kegiatan luar ruang', items: ['Study tour & field trip', 'Outbound', 'Kunjungan industri'], image: null },
    ],
    heroSlides: [
        { title: 'Mahkota ilmu untuk generasi berakhlak mulia.', body: 'Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.', image: null, imageMobile: null, link: { url: '/#jenjang', label: 'Lihat enam jenjang' } },
        { title: 'Belajar dengan adab dan prestasi', body: 'Kurikulum nasional terbaru yang terpadu dengan nilai Islam dan tahfidz.', image: null, imageMobile: null, link: { url: '/#kehidupan', label: 'Lihat kegiatan siswa' } },
        { title: 'Satu keluarga, enam jenjang', body: 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara.', image: null, imageMobile: null, link: { url: '/#tentang', label: 'Tentang yayasan' } },
    ],
    facilities: [
        { name: 'Kolam renang', image: null },
        { name: 'Perpustakaan', image: null },
        { name: 'Laboratorium komputer', image: null },
        { name: 'Taman bermain', image: null },
        { name: 'Mushola', image: null },
        { name: 'Lapangan olahraga', image: null },
        { name: 'Bank Mini & Tiara Mart', image: null },
        { name: 'UKS', image: null },
        { name: 'Gazebo', image: null },
    ],
    spmbSteps: ['Isi formulir pendaftaran', 'Tim SPMB menghubungi Anda', 'Kunjungi sekolah', 'Selesaikan administrasi'],
    ambulance: { enabled: true, phone: '6281287814227', phoneLabel: '0812 8781 4227', text: '' },
    popups: [],
    ticker: [],
    testimonials: [
        { name: 'Ibu Ayugumay', role: 'Wali murid SDIT & TKIT', units: ['sdit', 'tkit'], summary: 'Melihat nilai, rasa percaya diri, dan tanggung jawab kedua anaknya terus tumbuh sejak bersekolah di Tiara Aksara.' },
        { name: 'Siti Saadah, S.Pd', role: 'Guru Kelas 1 SDIT', units: ['sdit'], summary: 'Mendampingi siswa yang cerdas, berkarakter, dan penuh potensi untuk tumbuh setiap hari.' },
        { name: 'Neneng Hasanah', role: 'Wali murid SMPIT', units: ['smpit'], summary: 'Puas dengan komunikasi sekolah yang terbuka dan perhatian guru kepada setiap anak.' },
        { name: 'Muhammad Fathan Syamil', role: 'Siswa SDIT', units: ['sdit'], summary: 'Berterima kasih kepada guru yang membimbing dengan sabar dan tulus.' },
        { name: 'Ibu Suci Nurfitriani', role: 'Wali murid TKIT', units: ['tkit'], summary: 'Mengapresiasi kehangatan bunda guru dalam mendampingi anak-anak belajar sambil bermain.' },
        { name: 'Afiqah Adelia Wijaya', role: 'Siswi kelas 8 SMPIT', units: ['smpit'], summary: 'Bisa menambah hafalan Al-Qur\'an sambil tetap fokus pada pelajaran akademik.' },
    ],
    news: [
        { slug: 'kamis-ceria-belajar-aktif-lewat-gerak-dan-bermain', unit: 'tkit', t: 'Kamis Ceria, belajar aktif lewat gerak dan bermain', d: 'Siswa TKIT belajar konsep baru melalui permainan gerak setiap Kamis.', image: null },
        { slug: 'sehat-itu-penting-siswa-sdit-ikuti-bias', unit: 'sdit', t: 'Sehat itu penting! Siswa SDIT ikuti BIAS', d: 'Bulan Imunisasi Anak Sekolah bersama Puskesmas Sangiang Jaya.', image: null },
        { slug: 'tiga-paslon-satu-pilihan-debat-pemilu-osis-smpit', unit: 'smpit', t: 'Tiga paslon, satu pilihan: debat & pemilu OSIS SMPIT', d: 'Siswa belajar berdemokrasi lewat debat terbuka dan pemungutan suara.', image: null },
    ],
    // Sumber pertanyaan: tiaraaksara.sch.id/faq (halaman resmi yayasan). Jawaban
    // disesuaikan dengan mekanisme situs baru ini — live menjawab "daftar lewat
    // Aplikasi Tiara Aksara Mobile", tapi proyek ini pendaftarannya lewat
    // aplikasi SPMB terpisah via tombol "Daftar" (CLAUDE §7, BR-001). Jenjang
    // di jawaban asli juga diperbaiki — live hanya menyebut 5 jenjang, tak
    // menyebut Pesantren. T-025: representasi fixture dari tabel `faqs`
    // (unit_id NULL, published) — lihat PageDataService.
    faqs: [
        { q: 'Mengapa memilih sekolah di Tiara Aksara?', a: 'Tiara Aksara memadukan kurikulum nasional, nilai-nilai Islam, dan pembinaan karakter secara seimbang — siswa unggul akademik sekaligus berakhlak mulia.' },
        { q: 'Kapan pendaftaran siswa baru dibuka?', a: 'Pendaftaran dibuka setiap tahun ajaran baru, biasanya mulai bulan Oktober hingga kuota terpenuhi.' },
        { q: 'Bagaimana cara mendaftar?', a: 'Klik tombol "Daftar" di situs ini untuk menuju aplikasi SPMB resmi, atau datang langsung ke sekolah.' },
        { q: 'Apa saja persyaratan pendaftaran?', a: 'Fotokopi akta kelahiran, kartu keluarga, pas foto terbaru, dan dokumen pendukung lain sesuai jenjang.' },
        { q: 'Berapa biaya pendaftaran dan pendidikan?', a: 'Informasi biaya dapat diperoleh langsung ke sekolah atau lewat brosur resmi.' },
        { q: 'Apakah menerima siswa pindahan?', a: 'Ya, sesuai kuota yang tersedia.' },
        { q: 'Jenjang pendidikan apa saja yang tersedia?', a: 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren — dengan kurikulum terpadu berbasis nilai Islam.' },
        { q: 'Bagaimana cara mendapat informasi lebih lanjut?', a: 'Hubungi kami lewat telepon/WhatsApp, media sosial, atau kunjungi sekolah langsung.' },
        { q: 'Apakah ada kegiatan ekstrakurikuler?', a: 'Ya, beragam ekstrakurikuler olahraga, seni, sains, dan keagamaan.' },
        { q: 'Apakah siswa mendapat seragam dari sekolah?', a: 'Ya, seragam disediakan setelah pendaftaran dan administrasi selesai.' },
        { q: 'Apakah ada daftar tunggu bila kuota penuh?', a: 'Ya, calon siswa dimasukkan daftar tunggu dan dihubungi bila ada kursi kosong.' },
        { q: 'Apakah pendaftaran dibatasi kuota per kelas?', a: 'Ya, tiap kelas punya kuota tertentu, sehingga pendaftaran ditutup bila kuota telah terpenuhi.' },
        { q: 'Apakah ada program pengenalan sekolah untuk siswa baru?', a: 'Ya, sekolah menerapkan masa adaptasi (MPLS) di awal masuk.' },
        { q: 'Apakah di Tiara Aksara ada Wisuda Tahfidz?', a: 'Ada, dilaksanakan bersamaan dengan wisuda akademik sebagai penghargaan bagi siswa yang telah menghafal Al-Qur’an.' },
    ],
};

export const site: SiteData = (typeof window !== 'undefined' && window.__PAGE_DATA__?.site) || fixtureSite;

export const waLink = (text: string, number: string = site.contact.whatsapp) => `https://wa.me/${number}?text=${encodeURIComponent(text)}`;

/** Nomor jenjang bila diisi di menu Unit, selain itu nomor yayasan (BR-002). */
export const whatsappOf = (unit?: { whatsapp?: string; whatsappLabel?: string }) => (unit?.whatsapp
    ? { number: unit.whatsapp, label: unit.whatsappLabel ?? unit.whatsapp }
    : { number: site.contact.whatsapp, label: site.contact.whatsappLabel });
