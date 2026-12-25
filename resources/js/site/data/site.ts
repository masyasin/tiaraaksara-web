import type { SiteData } from '@/types/page-data';

// Fixture T-024 — sumber sama dengan `data/prototype.json` yang sudah
// di-seed ke DB (T-014, PrototypeContentSeeder). T-025 mengganti sumber ini
// dengan `window.__PAGE_DATA__.site` tanpa mengubah komponen pemakainya.
const fixtureSite: SiteData = {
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
    },
    portalTheme: {
        paper: '255 255 255',
        ink: '20 45 53',
        brand: '14 124 132',
        deep: '13 76 96',
        accent: '15 132 140',
        soft: '230 247 249',
        brandDark: '79 196 199',
        softDark: '17 40 46',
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
        { title: 'Mahkota ilmu untuk generasi berakhlak mulia.', body: 'Sekolah Islam ramah anak di Kota Tangerang. Dari TKQ hingga pesantren, dalam satu yayasan sejak 1997.', image: null },
        { title: 'Belajar dengan adab dan prestasi', body: 'Kurikulum nasional terbaru yang terpadu dengan nilai Islam dan tahfidz.', image: null },
        { title: 'Satu keluarga, enam jenjang', body: 'TKQ, TKIT, SDIT, SMPIT, SMKIT, dan Pesantren Tiara Aksara.', image: null },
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
