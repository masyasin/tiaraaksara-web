export const ROOT_DOMAIN = "tiaraaksara.sch.id";

export const contact = {
  yayasan: "Yayasan Lembaga Islam Tiara Aksara",
  address:
    "Jl. H. Aning No.17 RT.001/RW.003, Kel. Sangiang Jaya, Kec. Periuk, Kota Tangerang, Banten",
  phone: "0812 8410 5330",
  whatsapp: "6281287814227",
  whatsappLabel: "0812 8781 4227",
  email: "admin@tiaraaksara.sch.id",
  hours: "Senin – Jumat, 07.00 – 14.00 WIB",
  brochure: "https://tiaraaksara.sch.id/ppdb/",
  maps: "https://maps.google.com/?q=Jl.+H.+Aning+No.17+Sangiang+Jaya+Periuk+Tangerang",
  socials: [
    { label: "Instagram", href: "https://www.instagram.com/tiaraaksara" },
    { label: "YouTube", href: "https://www.youtube.com/@SekolahIslamTiaraAksara" },
    { label: "TikTok", href: "https://www.tiktok.com/@sekolahislam_tiaraaksara" },
    { label: "Facebook", href: "https://www.facebook.com/share/1CNPTzfxZx/" },
  ],
};

/**
 * Where the registration form sends its data.
 * Leave empty to hand the data to WhatsApp (pre-filled message to the SPMB number).
 * Set to an API URL (e.g. "https://api.tiaraaksara.sch.id/spmb") to POST JSON instead.
 */
export const REGISTER_ENDPOINT = "";

export const waLink = (text: string) =>
  `https://wa.me/${contact.whatsapp}?text=${encodeURIComponent(text)}`;

export const stats = [
  { value: 1039, suffix: "", label: "Siswa aktif" },
  { value: 96, suffix: "", label: "Guru & tenaga kependidikan" },
  { value: 576, suffix: "+", label: "Alumni" },
  { value: 15, suffix: "", label: "MoU perusahaan mitra" },
];

export const reasons = [
  { t: "Didampingi konsultan pendidikan", d: "Program sekolah dirancang bersama konsultan agar mutu terjaga di setiap jenjang." },
  { t: "Terakreditasi A", d: "Mutu layanan pendidikan yang telah diakui secara resmi." },
  { t: "Guru kompeten", d: "Pendidik yang sabar, tulus, dan terus belajar." },
  { t: "Program unggulan", d: "Tahfidz, Multiple Intelligence, hingga kelas industri." },
  { t: "Lokasi strategis", d: "Mudah dijangkau di Periuk, Kota Tangerang." },
  { t: "Lingkungan bersih & nyaman", d: "Ruang belajar yang tertata, hijau, dan ramah anak." },
  { t: "Fasilitas modern & lengkap", d: "Dari laboratorium hingga kolam renang." },
  { t: "Ekstrakurikuler beragam", d: "Pramuka, silat, hadroh, paskibra, dan lainnya." },
  { t: "Pembiasaan ibadah", d: "Ibadah wajib dan sunnah menjadi kebiasaan harian." },
  { t: "Kurikulum terbaru", d: "Kurikulum nasional terkini yang dipadukan nilai Islam." },
];

export const programs = [
  { t: "Keagamaan", items: ["Pembiasaan ibadah harian", "Tahsin & tahfidz Al-Qur'an", "Menulis Al-Qur'an"] },
  { t: "Kreativitas seni", items: ["Cooking class", "Tari & menggambar", "Melukis", "Market Day"] },
  { t: "Ekstrakurikuler", items: ["Pramuka & Paskibra", "Pencak silat", "Hadroh & Rohis", "Olahraga & PMR"] },
  { t: "Kegiatan luar ruang", items: ["Study tour & field trip", "Outbound", "Kunjungan industri"] },
];

export const facilities = [
  "Ruang kelas", "Lapangan", "Mushola", "Unit kesehatan sekolah", "Perpustakaan",
  "Ruang bimbingan konseling", "Bank Mini & Tiara Mart", "Taman bermain", "Kolam renang",
  "Laboratorium", "Gedung sekolah", "Gazebo", "Toilet bersih",
];

export type Testimonial = { name: string; role: string; units: string[]; summary: string };

// Diringkas dari testimoni yang tampil di situs saat ini.
export const testimonials: Testimonial[] = [
  { name: "Ibu Ayugumay", role: "Wali murid SDIT & TKIT", units: ["sdit", "tkit"], summary: "Melihat nilai, rasa percaya diri, dan tanggung jawab kedua anaknya terus tumbuh sejak bersekolah di Tiara Aksara." },
  { name: "Siti Saadah, S.Pd", role: "Guru Kelas 1 SDIT", units: ["sdit"], summary: "Mendampingi siswa yang cerdas, berkarakter, dan penuh potensi untuk tumbuh setiap hari." },
  { name: "Neneng Hasanah", role: "Wali murid SMPIT", units: ["smpit"], summary: "Puas dengan komunikasi sekolah yang terbuka dan perhatian guru kepada setiap anak." },
  { name: "Muhammad Fathan Syamil", role: "Siswa SDIT", units: ["sdit"], summary: "Berterima kasih kepada guru yang membimbing dengan sabar dan tulus." },
  { name: "Ibu Suci Nurfitriani", role: "Wali murid TKIT", units: ["tkit"], summary: "Mengapresiasi kehangatan bunda guru dalam mendampingi anak-anak belajar sambil bermain." },
  { name: "Afiqah Adelia Wijaya", role: "Siswi kelas 8 SMPIT", units: ["smpit"], summary: "Bisa menambah hafalan Al-Qur'an sambil tetap fokus pada pelajaran akademik." },
];

export const news = [
  { unit: "tkit", t: "Kamis Ceria, belajar aktif lewat gerak dan bermain", d: "Siswa TKIT belajar konsep baru melalui permainan gerak setiap Kamis." },
  { unit: "sdit", t: "Sehat itu penting! Siswa SDIT ikuti BIAS", d: "Bulan Imunisasi Anak Sekolah bersama Puskesmas Sangiang Jaya." },
  { unit: "smpit", t: "Tiga paslon, satu pilihan: debat & pemilu OSIS SMPIT", d: "Siswa belajar berdemokrasi lewat debat terbuka dan pemungutan suara." },
];

export const history = [
  { y: "1997", t: "Berawal dari TPA kecil", d: "25 April 1997, Abah Saiful Milah merintis Taman Pendidikan Al-Qur'an di Kp. Gebang." },
  { y: "Tumbuh", t: "Satu per satu jenjang hadir", d: "TKQ, TKIT, SDIT, SMPIT, hingga SMK dibuka untuk menjawab kebutuhan keluarga muslim di Tangerang." },
  { y: "Kini", t: "Lebih dari seribu siswa", d: "1.039 siswa, 96 pendidik, dan 576+ alumni dalam naungan YLI Tiara Aksara." },
  { y: "Berikutnya", t: "Pesantren Tiara Aksara", d: "Melengkapi perjalanan pendidikan dengan kehidupan berasrama yang berpusat pada Al-Qur'an." },
];
