<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * Teks situs lama (tiaraaksara.sch.id) apa adanya, termasuk salah ketik yang
 * masih harus dirapikan sekolah sebelum terbit. Tidak memuat NUPTK, tempat
 * atau tanggal lahir, maupun nama anak pada testimoni.
 */
final class LegacyContentData
{
    /**
     * @return list<array{0: string, 1: string, 2: list<string>, 3: bool}> nama, jabatan, unit, kepala
     */
    public static function staff(): array
    {
        $staff = [
            ['H. Saiful Milah, S.Pd.I', 'Ketua Yayasan', [], true],
            ['Bintang Garda Nusantara, S.H', 'Wakil Ketua Yayasan', [], false],
            ['H. Ferdinal Lafendry, M.A., M.M', 'Konsultan Pendidikan', [], false],
            ['Eneng Tuti Agustianty', 'Sekretaris Yayasan', [], false],
            ['Muhammad Haikal Machpudz', 'Kepala Bagian Sarana dan Prasarana', [], false],
            ['Muhamad Ali Marasabeesy, BA', 'Kepala Bagian Umum dan Rumah Tangga', [], false],

            ['Lisnawati, S.Pd', 'Kepala TKQ & TKIT Tiara Aksara', ['tkq', 'tkit'], true],
            ['Siti Nuriyah, S.Pd', 'Guru', ['tkq', 'smkit'], false],
            ['Tati Rofikoh, S.Pd', 'Guru', ['tkq'], false],
            ['Hesti, S.Pd', 'Guru', ['tkq', 'tkit'], false],
            ['Siti Nurlaelah, S.Pd', 'Guru', ['tkit'], false],
            ['Yayah Haryanti, S.Pd.Aud', 'Guru', ['tkit'], false],
            ['Sri Nurindah, S.Pd', 'Guru', ['tkit'], false],

            ['Fitria Rachmawati, S.P., S.Pd', 'Kepala SDIT Tiara Aksara', ['sdit'], true],
            ['Siti Sa\'adah, S.Pd.I', 'Wakil Kepala Sekolah Bidang Kesiswaan & Wali Kelas', ['sdit'], false],
            ['Agus Nugraha, S.S, S.Pd', 'Wakil Kepala Sekolah Bidang Kurikulum & Wali Kelas', ['sdit', 'smkit'], false],
            ['Muhamad Jaelani, S.Kom', 'Sekretaris & Operator', ['sdit', 'smkit'], false],
            ['M. Fikri Tanjung, S.Pd', 'Bendahara & Wali Kelas', ['sdit'], false],
            ['Ade Nurindah, S.Pd.I', 'Koordinator Keagamaan & Wali Kelas', ['sdit'], false],
        ];

        foreach ([
            'Zahra Aulia, S.Pd', 'Hajah Sarimah, S.Pd', 'Indah Febriyanti, S.Pd', 'Nabilla Aurlya Sandra, S.Pd',
            'Rara Mustikawati, S.Pd', 'Nila Najati, S.Pd', 'Rispiena Auli Bilqis, S.Pd', 'Rizka Amalia, S.Pd',
            'Sulastri, S.Pd', 'Suheriyah, S.Pd', 'Erna Herawati, S.Pd.I', 'Ninik Syahidatul Ainiyah, S.Ag',
            'Mar\'atun Najiah, M.Pd',
        ] as $name) {
            $staff[] = [$name, 'Wali Kelas', ['sdit'], false];
        }

        foreach ([
            'Rahmat Azis Pamungkas, S.Pd.I', 'Kusnandar Dodi Rahmat, S.Pd.I', 'M. Mu\'amer Khadafi, S.Kom',
            'Rita, M.Pd', 'Alfiyanah Uswatun Hasan, S.Pd', 'Hanesta Ikhsan Maulana, S.E', 'Ariyani, S.Pd',
            'Cindy Nindya Sari, S.Pd',
        ] as $name) {
            $staff[] = [$name, 'Guru Bidang Studi', ['sdit'], false];
        }

        array_push(
            $staff,
            ['Sukma Sanjaya, S.Kom', 'Kepala SMPIT Tiara Aksara', ['smpit'], true],
            ['Hamzah Fansuri, A.Md', 'Wakil Kepala Sekolah Bidang Kesiswaan', ['smpit', 'smkit'], false],
            ['Samsudin, S.Pd', 'Wakil Kepala Sekolah Bidang Kurikulum', ['smpit', 'smkit'], false],
            ['Kresno Pambudi', 'Sekretaris / Operator', ['smpit'], false],
            ['Meila Pujiani, S.Pd', 'Bendahara / Wali Kelas 9.A', ['smpit'], false],
            ['Anang Ainun Najib, S.Sos', 'Koordinator Keagamaan / Wali Kelas 9.B', ['smpit'], false],
            ['Rhadita May Putri Setiani, S.Pd', 'Pembina Osis / Wali Kelas 8.C', ['smpit'], false],
            ['Rifat Husnul Ma\'api, S.Sos., M.Pd', 'Wali Kelas 7.A', ['smpit'], false],
            ['Nurmiati, S.Pd', 'Wali Kelas 7.B', ['smpit'], false],
            ['Rully Bachtiar, S.Pd., M.Si', 'Wali Kelas 7.C', ['smpit'], false],
            ['N. Roihatul Jannah, S.Ag., S.Pd', 'Wali Kelas 8.A', ['smpit'], false],
            ['Zulqowilhaqu Raniyatna', 'Guru Bidang Studi', ['smpit'], false],
            ['Sumirat, S.Pd.I', 'Guru Bidang Studi', ['smpit'], false],
            ['Ghozali Anwar', 'Guru Bidang Studi', ['smpit'], false],
            ['Zaenal Arifin, S.Pd.I', 'Guru Bidang Studi', ['smpit'], false],
            ['Syilvi Sukriah, S.Psi', 'Wali Kelas & Guru Bimbingan Konseling', ['smpit', 'smkit'], false],

            ['H. Sayuti, S.Pd., M.Si', 'Kepala SMK Tiara Aksara', ['smkit'], true],
            ['Tuti Maryani, S.S', 'Wakil Kepala Sekolah Bidang Kesiswaan / Wali Kelas 12 TJKT', ['smkit'], false],
            ['Khoirunnisa, S.H.I.', 'Wakil Kepala Sekolah Bidang Kurikulum / Wali Kelas 12 DKV', ['smkit'], false],
            ['Risa Handayani, S.Ap', 'Wakil Kepala Bidang Hubungan Masyarakat dan Industri / Kepala Bursa Kerja Khusus', ['smkit'], false],
            ['Mohamad Iqbal Jazuli, S.Kom', 'Sekretaris / Operator / Kepala Program Jurusan TJKT', ['smkit'], false],
            ['Sherly Berliana, S.Pd', 'Bendahara / Kepala Program MP / Wali Kelas 11 MP', ['smkit'], false],
            ['Achmad Sidiq, S.Pd.I', 'Koordinator Keagamaan', ['smkit'], false],
            ['Maulida Sarah Azzahra, S.Pd.', 'Pembina OSIS', ['smkit'], false],
            ['Hartati Kusumawati, S.P', 'Kepala Program Akuntansi / Wali Kelas 12 Akuntansi', ['smkit'], false],
            ['Felly Delvianita, S.Ds', 'Kepala Program DKV / Wali Kelas 11 DKV', ['smkit'], false],
            ['Ismiati Nurul Aeni, S.Pd', 'Wali Kelas 10 TKJT', ['smkit'], false],
            ['Dra. Supami', 'Guru Bidang Studi', ['smkit'], false],
            ['Silfianah, A.Md', 'Guru Bidang Studi', ['smkit'], false],
            ['Aji Malik Dwi Putro, S.Pd', 'Guru Bidang Studi', ['smkit'], false],
            ['Andu Suherman, S.Kom', 'Guru Bidang Studi', ['smkit'], false],
        );

        return $staff;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: int|null}> unit, judul, uraian, tingkat, tahun
     */
    public static function achievements(): array
    {
        return [
            ['tkq', 'Sekolah Teladan se-Kota Tangerang', 'TKQ Tiara Aksara meraih predikat Sekolah Teladan se-Kota Tangerang.', 'Tingkat kota', 2023],
            ['tkit', 'Juara 2 Lomba SIMPAY se-Kota Tangerang', 'TKIT Tiara Aksara meraih Juara 2 Lomba SIMPAY se-Kota Tangerang dalam rangka Hari Anak Nasional 2025.', 'Tingkat kota', 2025],
            ['sdit', 'Penghargaan Sekolah Adiwiyata', 'Penghargaan Adiwiyata Kota Tangerang 2023 untuk kepedulian lingkungan sekolah.', 'Tingkat kota', 2023],
            ['sdit', 'Juara Harapan 1 Sekolah Sehat', 'SDIT Tiara Aksara meraih Juara Harapan 1 Sekolah Sehat.', 'Tingkat kota', 2024],
            ['smpit', 'Juara 3 Lomba Tari Tradisional Provinsi Banten', 'Kategori SMP, diselenggarakan Putra Putri Budaya Banten.', 'Tingkat provinsi', 2025],
            ['smpit', 'Juara 2 STQ Kecamatan Jatiuwung', 'Juara 2 Seleksi Tilawatil Qur’an tingkat Kecamatan Jatiuwung, Kota Tangerang.', 'Tingkat kecamatan', 2025],
            ['smpit', 'Juara 1 Pencak Silat Arya Kamuning Cup', 'SMPIT Tiara Aksara meraih Juara 1 Pencak Silat di Arya Kamuning Cup.', '', 2025],
            ['smpit', 'Juara 2 Seni Tunggal Baku Arya Kamuning Cup', 'SMPIT Tiara Aksara meraih Juara 2 Seni Tunggal Baku di Arya Kamuning Cup.', '', 2025],
            ['smkit', 'Anggota Paskibraka Kota Tangerang', 'Dua tahun berturut-turut siswi SMK Tiara Aksara menjadi anggota Paskibraka Kota Tangerang dan Kecamatan Periuk.', 'Tingkat kota', null],
            ['smkit', 'Juara 1 Accounting and Tax Competition', 'Accounting and Tax Competition 2024 di Jakarta.', 'Tingkat nasional', 2024],
            ['smkit', 'Juara 1 Festival Economy Competition se-Tangerang Raya', 'Festival Economy Competition se-Tangerang Raya 2024.', '', 2024],
            ['smkit', 'Accounting Challenge se-Banten', 'Juara 1 pada 2023 dan Juara 2 pada 2024 di Serang.', 'Tingkat provinsi', 2024],
            ['smkit', 'Medali O2SN', 'Juara 1 renang putra, Juara 2 atletik putri, dan Juara 3 bulutangkis putri.', '', 2024],
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}> tanggal, judul, uraian
     */
    public static function events(): array
    {
        return [
            ['2026-09-16', 'Meriah & Penuh Berkah! Tiara Aksara Bersholawat Bareng Sulis Cinta Rasul', 'Tabligh Akbar dan Sholawat Bersama dalam rangka memperingati Maulid Nabi Muhammad SAW bersama Sulis Cinta Rasul.'],
            ['2025-09-24', 'Spektakuler! Tiara Aksara Bersholawat Peringati Maulid Nabi Muhammad SAW Bareng Alma Esbeye', 'Sholawat Bersama memperingati Maulid Nabi Muhammad SAW bersama Alma Esbeye.'],
            ['2025-04-28', 'Gak Mau Ketinggalan! Gebyar Milad Tiara Aksara ke-28, Seru dan Meriah Banget', 'Gebyar puncak Milad ke-28 Sekolah Islam Tiara Aksara, mengusung tema “Sehat Iman, Generasi Cerdas”.'],
            ['2025-02-06', 'Bersholawat Bareng Anisa Rahman: Momen Isra Mi’raj Paling Syahdu dan Hits Tahun Ini!', 'Bersholawat Bersama Anisa Rahman dalam rangka memperingati Isra Mi’raj Nabi Muhammad SAW.'],
            ['2024-09-19', 'Bersholawat Bareng Haddad Alwi, Bikin Semua Ikutan Terhanyut', 'Sholawat Bersama memperingati Maulid Nabi Muhammad SAW bersama Haddad Alwi.'],
            ['2024-05-02', 'Epic Banget! Tiara Aksara Tutup Milad ke-27 dengan Sholawat Syahdu Bareng Syakir Daulay', 'Puncak perayaan Milad Tiara Aksara ke-27 lewat Tabligh Akbar dan sholawat bareng Syakir Daulay.'],
            ['2024-02-22', 'Tabligh Akbar Isra Mi’raj Bareng Ust. Pantun, Ceramahnya Bikin Hati Adem Banget!', 'Tabligh Akbar memperingati Isra Mi’raj Nabi Muhammad SAW bersama Ust. Pantun.'],
            ['2023-10-25', 'Gak Cuma Ceramah, Ust. Maulana Bikin Hati Meleleh & Ngakak Bareng!', 'Tabligh Akbar memperingati Maulid Nabi Muhammad SAW bersama Ust. Maulana.'],
            ['2023-02-23', 'Closing Milad Tiara Aksara ke-26 Pecah! Ust. Solmed Hadirkan Tausiyah yang Bikin Merinding!', 'Tabligh Akbar Maulid Nabi Muhammad SAW dan Closing Ceremony Milad ke-26 bersama Ust. Solmed.'],
        ];
    }

    /**
     * Brosur di Google Drive. Tautan SDIT diambil dari halaman "program
     * sekolah" (berkas `brosur SDIT.pdf`); halaman brosur lama masih menunjuk
     * PDF di server lama yang hilang saat domain dipindah.
     *
     * @return list<array{0: string, 1: string, 2: string}> unit, judul, url
     */
    public static function downloads(): array
    {
        $drive = 'https://drive.google.com/uc?export=download&id=';

        return [
            ['tkq', 'Brosur TKQ Tiara Aksara', $drive.'17r2ArQ04mLzempvUOTtPtbkLbNVnIPD4'],
            ['tkit', 'Brosur TKIT Tiara Aksara', $drive.'1cdUKSNM-WdEWYOqVWggDKn4z-c3-Y7Q6'],
            ['sdit', 'Brosur SDIT Tiara Aksara', $drive.'1-GoJ9-yxEi1bk-geuucQ7H_6n919FahG'],
            ['smpit', 'Brosur SMPIT Tiara Aksara', $drive.'1JTcjDC62sz560JNEPXSwK6zXIqZZNndj'],
            ['smkit', 'Brosur SMK Tiara Aksara', $drive.'1P4GZEbi4JUiWJIwJw28Gcoel2TUZrde-'],
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: string}> nama, peran, kutipan, unit
     */
    public static function testimonials(): array
    {
        $hidden = 'Nama tidak ditampilkan';

        return [
            [$hidden, 'Siswi SMK Tiara Aksara', 'Sebagai siswi SMK Tiara Aksara, aku bangga bisa jadi petugas pembawa baki pada upacara kemerdekaan RI di sekolah. Rasanya seru dan menegangkan, tapi pengalaman ini bikin aku belajar disiplin, tanggung jawab, dan kerja sama tim. Momen ini nggak akan pernah aku lupain!', 'smkit'],
            [$hidden, 'Alumni TKIT Tiara Aksara', 'Aku suka sekolah, soalnya ada banyak mainan sama belajar bareng Bunda. Aku seneng nyanyi, hafalin doa, sama baca huruf hijaiyah. Temen-temennya baik, suka main bareng aku. Sekolahnya lucuuu… aku jadi pengen sekolah terus!', 'tkit'],
            ['Ratih Dwimbantari Putri, S.E.', 'Orang tua siswa', 'Sebagai orang tua, saya sangat bangga melihat anak saya berprestasi di Tiara Aksara. Sekolah ini tidak hanya mendukung akademik, tapi juga menumbuhkan karakter dan percaya dirinya. Terima kasih kepada guru-guru Tiara Aksara yang selalu membimbingnya.', ''],
            [$hidden, 'Alumni SDIT Tiara Aksara', 'Mengikuti wisuda akbar di Tiara Aksara adalah momen yang tak terlupakan. Bangga sekaligus haru melihat semua perjuangan terbayar. Terima kasih untuk guru-guru Tiara Aksara yang membimbing dan menginspirasi kami.', 'sdit'],
            ['Fitria Rachmawati, S.P., S.Pd', 'Kepala SDIT Tiara Aksara', 'Sekolah kami tidak hanya fokus pada prestasi akademik, tapi juga menumbuhkan karakter, akhlak, dan rasa percaya diri siswa. Melihat mereka tumbuh menjadi pribadi yang cerdas dan berakhlak baik adalah kebahagiaan terbesar bagi kami.', 'sdit'],
            [$hidden, 'Siswa SDIT Tiara Aksara', 'Aku suka banget sekolah di Tiara Aksara! Gurunya baik-baik, suka ngajarin pelan-pelan kalau aku belum paham. Temen-temennya juga asik, jadi betah deh setiap hari ke sekolah. Apalagi kalau ada waktu main di taman sekolah, seruuuu!', 'sdit'],
            [$hidden, 'Siswa SMK Tiara Aksara', 'Belajar di SMK Tiara Aksara tuh bener-bener ngebantu aku buat nyiapin masa depan. Kita gak cuma dapat teori, tapi juga praktek yang langsung nyambung sama dunia kerja. Pokoknya aku merasa lebih siap buat melangkah setelah lulus nanti.', 'smkit'],
            [$hidden, 'Alumni SMPIT Tiara Aksara', 'Mengikuti wisuda akbar di Tiara Aksara adalah momen yang sangat berkesan. Bangga dan haru melihat semua usaha selama ini terbayar. Terima kasih kepada guru-guru SMPIT Tiara Aksara yang membimbing dan menginspirasi kami.', 'smpit'],
            ['Agustina', 'Orang tua siswa', 'Sebagai orang tua, saya sangat terharu melihat anak saya mengikuti wisuda tahfidz di Tiara Aksara. Terima kasih kepada guru-guru Tiara Aksara yang membimbing dan mendampingi anak kami dengan sabar.', ''],
            [$hidden, 'Siswa TKIT Tiara Aksara', 'Aku senang banget kalau belajar renang di sekolah! Airnya segar, mainnya seru, terus Bunda ngajarin gerakan renang sama cara nyelam. Aku jadi betah dan senang tiap hari kalau ada waktu renang.', 'tkit'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}> slug => judul, pengantar, isi
     */
    public static function pages(): array
    {
        return [
            'profil' => [
                'Profil Yayasan',
                'Sekolah Para Juara, Ramah Anak, Multiple Intteligence Dan Berkarakter Islami',
                self::profileBody(),
            ],
            'kurikulum' => [
                'Kurikulum & Program Pembelajaran',
                'Kurikulum Nasional yang dipadukan dengan pendidikan Islami dan pembiasaan keagamaan.',
                self::curriculumBody(),
            ],
            'panduan-pendaftaran' => [
                'Panduan Pendaftaran Siswa Baru',
                'Daftar secara online lewat aplikasi Tiara Aksara Mobile, atau datang langsung ke sekolah.',
                self::registrationGuideBody(),
            ],
        ];
    }

    /** Alur dari halaman "pendaftaran siswa baru" situs lama, tanpa potret layar aplikasinya. */
    private static function registrationGuideBody(): string
    {
        return <<<'HTML'
            <h2>Unduh dan Buka Aplikasi</h2>
            <ol>
            <li>Buka Google Play Store di ponsel Android, cari “Tiara Aksara Mobile”, lalu pasang.</li>
            <li>Buka aplikasinya dengan koneksi internet yang stabil, tekan “Mulai”, lalu pilih “Pendaftaran Siswa Baru”.</li>
            </ol>
            <h2>Buat Akun Orang Tua</h2>
            <ol>
            <li>Isi nama orang tua atau wali, nomor HP yang aktif, dan kata sandi untuk masuk ke aplikasi.</li>
            <li>Setelah formulir terkirim, admin Tiara Aksara mengirim tautan verifikasi akun ke WhatsApp orang tua.</li>
            </ol>
            <h2>Lengkapi Data dan Bayar</h2>
            <ol>
            <li>Isi data ayah, ibu, dan wali (opsional), lalu data peserta didik beserta unit yang dituju: TKQ, TKIT, SDIT, SMPIT, atau SMK.</li>
            <li>Lihat tahapan seleksi dan biaya formulir, lalu bayar lewat virtual account atau transfer. Status berubah menjadi “Lunas” setelah pembayaran masuk.</li>
            <li>Lengkapi data siswa dan unggah berkas persyaratan dalam format JPEG.</li>
            <li>Admin memverifikasi data. Calon siswa diterima setelah data lengkap, berkas terunggah, dan pembayaran tahap 1–3 selesai.</li>
            </ol>
            <h2>Daftar Langsung di Sekolah</h2>
            <ol>
            <li>Datang ke Sekretariat Yayasan Tiara Aksara, Jl. H. Aning, Sangiang Jaya, Kec. Periuk, Kota Tangerang, pukul 07.00–14.00.</li>
            <li>Isi data pendaftaran di komputer yang disediakan, dibantu panitia SPMB.</li>
            <li>Kumpulkan berkas persyaratan dan kirim hasil pindainya ke WhatsApp admin.</li>
            <li>Bayar lewat virtual account atau tunai, lalu tunggu konfirmasi verifikasi dari panitia.</li>
            </ol>
            HTML;
    }

    /**
     * Uraian satu kalimat dari halaman fasilitas situs lama.
     *
     * @return array<string, string> slug fasilitas => uraian
     */
    public static function facilities(): array
    {
        return [
            'ruang-kelas' => 'Ruang kelas di Tiara Aksara dilengkapi rak buku dan pojok baca yang menarik, menciptakan suasana belajar yang menyenangkan sekaligus menumbuhkan minat baca sejak dini.',
            'lapangan' => 'Lapangan serbaguna di Tiara Aksara dilengkapi dengan fasilitas untuk badminton, futsal, voli, dan basket, jadi tempat seru bagi siswa menyalurkan energi, semangat sportivitas, dan kekompakan tim!',
            'mushola' => 'Mushola yang bersih dan nyaman di Tiara Aksara jadi tempat terbaik bagi siswa untuk beribadah, menenangkan hati, dan mendekatkan diri kepada Allah di tengah aktivitas belajar.',
            'unit-kesehatan-sekolah' => 'UKS Tiara Aksara hadir sebagai pusat layanan kesehatan siswa, tempat edukasi hidup sehat, dan respons cepat saat darurat di sekolah.',
            'perpustakaan' => 'Perpustakaan Tiara Aksara jadi ruang nyaman untuk membaca, belajar mandiri, dan menumbuhkan minat literasi sejak dini.',
            'ruang-bimbingan-konseling' => 'Ruang BK di Tiara Aksara jadi tempat nyaman bagi siswa untuk curhat, mendapat bimbingan, dan menemukan solusi dengan pendampingan guru yang hangat dan peduli.',
            'bank-mini-tiara-mart' => 'Bank Mini Sekolah menjadi tempat resmi untuk menerima berbagai pembayaran keuangan siswa, sedangkan Tiara Mart hadir layaknya minimarket di lingkungan sekolah, menyediakan kebutuhan harian siswa dan guru dengan mudah dan terjangkau.',
            'taman-bermain' => 'Taman bermain TKIT & TPQ Tiara Aksara dirancang aman dan menyenangkan, jadi tempat tumbuh kembang motorik dan sosialisasi anak.',
            'kolam-renang' => 'Serunya belajar sambil bermain air di kolam renang TKIT Tiara Aksara! Anak-anak bisa belajar berenang dengan aman dan ceria, ditemani guru-guru yang sabar dan sayang anak.',
            'laboratorium' => 'Belajar di Tiara Aksara makin seru dengan fasilitas laboratorium yang lengkap dan modern! Siswa bisa langsung praktik sains dan teknologi dengan cara yang menyenangkan dan interaktif.',
            'gedung-sekolah' => 'Gedung Sekolah Tiara Aksara didesain modern, nyaman, dan ramah anak, menciptakan lingkungan belajar yang menyenangkan dan mendukung tumbuh kembang siswa di setiap jenjang.',
            'gazebo' => 'Gazebo-gazebo cantik di Tiara Aksara jadi tempat favorit siswa untuk belajar santai, berdiskusi, atau sekadar istirahat di tengah suasana yang asri dan teduh.',
            'toilet-bersih' => 'Toilet di Tiara Aksara bersih, terawat, dan ramah anak menjaga kenyamanan dan kebersihan siswa selama beraktivitas di sekolah.',
        ];
    }

    /**
     * Isian profil unit. Mata pelajaran SMK tidak diambil: di situs lama
     * isinya salinan teks SMPIT.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function units(): array
    {
        $greeting = static fn (string ...$paragraphs): string => implode("\n\n", [
            'Assalamu’alaikum wr. wb.', ...$paragraphs, 'Wassalamu’alaikum wr. wb.',
        ]);
        $extra = static fn (array $required, array $optional): array => [
            ...array_map(static fn (string $name): array => ['name' => $name, 'type' => 'wajib'], $required),
            ...array_map(static fn (string $name): array => ['name' => $name, 'type' => 'pilihan'], $optional),
        ];
        $generalSubjects = [
            'PAI', 'PKN', 'Bahasa Indonesia', 'Matematika', 'IPAS', 'SBDP', 'PJOK', 'Bahasa Inggris', 'Komputer',
            'Tahfidz', 'Baca Tulis Al-Qur’an', 'SKI', 'Bahasa Arab', 'Fiqih',
        ];

        return [
            'tkq' => [
                'head_greeting' => $greeting(
                    'Alhamdulillah, TKQ Tiara Aksara hadir untuk menanamkan kecintaan kepada Al-Qur’an dan ajaran Rasulullah sejak usia dini.',
                    'Website ini menjadi sarana informasi seputar profil, kegiatan, dan fasilitas TKQ Tiara Aksara.',
                ),
                'vision' => 'Lembaga Pendidikan Yang Mencetak generasi Qur’ani yang Memiliki Pengetahuan, Keterampilan, dan Berkepribadian akhlaqul karimah.',
                'missions' => [
                    'Pengembangan kemampuan baca tulis Al Qur’an',
                    'Menumbuhkan dasar – dasar keimanan dan ketaqwaan kepada Allah SWT melaui kegiatan pembelajaran dan Praktek Ibadah',
                    'Mengamalkan ibadah praktis dan menghafal do’a – do’a harian serta surat – surat pendek.',
                    'Mengembangkan seluruh kemampuan minat dan bakat anak sesuai dengan tahap perkembangannya',
                    'Membentuk peserta didik menjadi pribadi yang berakhlak mulia.',
                ],
                'subjects' => ['Huruf Hijaiyah', 'Angka Arab', 'Fiqih', 'Praktek Ibadah', 'Tahfidz', 'Do’a harian', 'Hadits pendek'],
                'extracurriculars' => $extra([], ['Tahfizh', 'Menari']),
            ],
            'tkit' => [
                'head_greeting' => $greeting(
                    'Alhamdulillah, TKIT Tiara Aksara hadir sebagai tempat belajar yang menyenangkan untuk menumbuhkan semangat belajar, akhlak islami, dan kemandirian anak.',
                    'Website ini menjadi sarana informasi seputar profil, kegiatan, dan fasilitas TKIT Tiara Aksara Kota Tangerang.',
                ),
                'vision' => 'Lembaga Pendidikan Yang Menghasilkan Sumber Daya Manusia Yang Memiliki Pengetahuan, Keterampilan, Berkarakter dan Berbudaya Pancasila Serta Mencetak Generasi Qur’ani.',
                'missions' => [
                    'Menanamkan Karakter Dasar Islami dan Membiasakan Praktek Ajaran Islam sesuai dengan perkembangan anak usia dini',
                    'Mengembangkan seluruh kemampuan minat dan bakat anak sesuai dengan tahap perkembangannya',
                    'Mengembangkan sosialisasi anak dengan lingkungan',
                    'Membangun kerjasama dengan orang tua siswa dalam rangka memperbaiki tumbuh kembang anak',
                ],
                'subjects' => ['Literasi & Numerasi dasar', 'Sains & Lingkungan', 'Seni & Kreativitas', 'Praktek Ibadah', 'Tahfidz', 'Keterampilan Sosial', 'Hadits pendek'],
                'extracurriculars' => $extra([], ['Tahfizh', 'Menari', 'Berenang']),
            ],
            'sdit' => [
                'head_greeting' => $greeting(
                    'Alhamdulillah, selamat datang di website resmi SDIT Tiara Aksara. Website ini menjadi sarana informasi dan silaturahmi antara sekolah, orang tua, dan siswa.',
                    'Kami percaya setiap anak memiliki potensi unik yang perlu dikembangkan melalui pembelajaran yang menyenangkan dan Islami. Bersama SDIT Tiara Aksara, mari membentuk generasi Qur’ani yang cerdas, berakhlak mulia, dan berprestasi.',
                ),
                'vision' => 'Lembaga Pendidikan yang memadukan antara pencapai hasil akademis dan ketrampilan pendidikan islami serta membentuk siswa dengan akhlakul karimah, serta peduli pada lingkungan',
                'missions' => [
                    'Membentuk manusia menjadi insan intelektual dan berpegang teguh pada ajaran Qur’an dan al Hadist',
                    'Menghasilkan lulusan yang senantiasa melandaskan segala tindakan kepada ridho Allah.',
                    'Meningkatkan dan mengembangkan Emosional question (EQ) dan Intelegent Question (IQ).',
                    'Menyiapkan siswa dalam melanjutkan kejenjang yang lebih tinggi yang memiliki ketrampilan hidup (Life Skill) yang sehat jasmani dan rohani, serta berguna dan bermanfaat bagi agama, bangsa dan negara.',
                    'Membentuk siswa yang ramah dan peduli terhadap lingkungan',
                    'Melaksanakan program 5 S (senyum, sapa, salam, santun, sedekah) dan 2 K (kebersihan diri dan kebersihan lingkungan)',
                ],
                'graduate_profile' => [
                    'Memiliki hafalan Al-Qur’an minimal Juz 30',
                    'Mandiri dalam melakukan aktifitas harian',
                    'Siap melanjukan kejenjang Pendidikan berikutnya',
                    'Kreatif dan berprestasi dibidang akademik dan no akademik',
                ],
                'subjects' => $generalSubjects,
                'extracurriculars' => $extra(
                    ['Pramuka', 'Pencak Silat', 'Rohis'],
                    ['Marawis', 'PMR', 'Tahfidz', 'Futsal', 'Volley', 'Cooking Class', 'Melukis', 'Menyanyi', 'English Class', 'Menari'],
                ),
            ],
            'smpit' => [
                'head_greeting' => $greeting(
                    'SMP Islam Tiara Aksara merupakan sekolah para juara dan penghafal Al-Qur’an yang mengembangkan potensi setiap peserta didik melalui perpaduan kurikulum nasional dan Jaringan Sekolah Islam Terpadu (JSIT).',
                    'Kami berkomitmen membentuk generasi yang cerdas, mandiri, berprestasi, dan berakhlak Qur’ani melalui pembelajaran yang memadukan ilmu pengetahuan, keimanan, dan akhlak. Komitmen ini didukung prestasi angkatan pertama yang meraih peringkat ke-4 dari 120 SMP/MTs se-Kota Tangerang.',
                ),
                'vision' => 'Mewujudkan Sekolah Islam Berkualitas yang Membentuk Generasi Bertaqwa, Cerdas, Berprestasi, Berkarakter dan Berwawasan Global',
                'missions' => [
                    'Menyelenggarakan Pendidikan Islam Terpadu Dengan Mengintegrasikan Ilmu Pengetahuan Umum Dengan Agama Islam',
                    'Menanamkan Kecintaan Kepada Alquran Melalui kegiatan Membaca, Memahami Dan Menghafal Al Quran',
                    'Membangun Karakter Islami melalui Proses Keteladanan, Pembiasaan, Dan Pendampingan',
                    'Mengembangkan Kemampuan Dalam Penguasaan Sains, Teknologi, Bahasa Dan Lifeskil Secara Seimbang.',
                    'Menciptakan Lingkungan Yang Kondusif, Bersih, Nyaman Dan Aman Untuk Mewujudkan Pembelajaran Efektif Dan Bermutu',
                ],
                'subjects' => $generalSubjects,
                'extracurriculars' => $extra(
                    ['Pramuka', 'Pencak Silat', 'Rohis'],
                    ['Takhosus', 'Futsal', 'PMR', 'Tari', 'Arabic Club', 'Hadroh', 'IT Club'],
                ),
            ],
            'smkit' => [
                'head_greeting' => $greeting(
                    'Selamat Datang di SMK Tiara Aksara, wahai para bintang masa depan!',
                    'Tahun ini, kalian telah melangkah ke dunia keahlian, keterampilan, dan karakter. Kami menyambut kalian sebagai keluarga baru dari jurusan Akuntansi, sang penjaga angka dan kejujuran; Manajemen Perkantoran, si jago administrasi dan komunikasi profesional; DKV, seniman visual masa kini, kreatif tanpa batas; serta TKJ, pahlawan jaringan dan teknologi yang tak kenal down!',
                    'Di sinilah tempat kalian belajar, berproses, dan tumbuh menjadi pribadi berakhlak mulia, siap menjadi tenaga kerja unggulan, wirausahawan hebat, dan pemimpin masa depan.',
                ),
                'vision' => 'Mewujudkan Siswa memiliki Iman dan Taqwa, Menguasai Ilmu Pengetahuan serta Teknology, Berprestasi dan Berjiwa Wirausaha',
                'missions' => [
                    'Membentuk pribadi yag berahlakul karimah, jujur dan Taat beribadah',
                    'Mengikuti Perkembangan IPTEK',
                    'Mengoptimalkan Proses Belajar Secara Profesional',
                    'Mengembangkan Sikap Kreatif, Inovatif dan Kompetitip',
                    'Mengembangkan Jiwa Kewirausahaan',
                ],
                'extracurriculars' => $extra(
                    ['Pramuka', 'Pencak Silat', 'Rohis'],
                    ['English Club', 'Futsal', 'Tahfidz', 'Paskibra', 'Hadroh', 'IT Club (Web Design)', 'Tari'],
                ),
            ],
        ];
    }

    private static function profileBody(): string
    {
        return <<<'HTML'
            <h2>Selayang Pandang dari Ketua Yayasan</h2>
            <p>Assalamualaikum Warahmatullahi Wabarakatuh</p>
            <p>Tiara Aksara adalah lembaga pendidikan yang berkomitmen mendidik generasi penerus bangsa menjadi anak-anak yang cerdas, disiplin, dan berakidah. Selama lebih dari 25 tahun, kami hadir untuk membimbing anak-anak belajar dengan cara yang menyenangkan sekaligus membentuk karakter dan akhlak mulia.</p>
            <p>Kami selalu berinovasi agar kegiatan belajar mengajar terasa seru, nyaman, dan efektif. Anak-anak didorong untuk aktif mengeksplorasi kemampuan mereka, baik dalam akademik maupun kreativitas. Suasana belajar yang hangat dan penuh perhatian membuat mereka merasa didukung sepenuhnya untuk berkembang.</p>
            <p>Tiara Aksara adalah rumah kedua bagi setiap anak. Di sini mereka belajar ilmu pengetahuan, membiasakan disiplin, menanamkan nilai islami, dan menggali potensi terbaik yang Allah titipkan. Dengan dukungan guru, orang tua, dan seluruh civitas akademika, kami percaya bersama-sama kita bisa mencetak generasi berprestasi, berkarakter islami, dan siap menghadapi masa depan.</p>
            <h2>Mengapa Memilih Tiara Aksara?</h2>
            <p>Tiara Aksara mendidik anak-anak menjadi cerdas, disiplin, dan berakidah. Dengan suasana belajar yang menyenangkan, guru yang peduli, dan fasilitas lengkap, anak-anak dapat berkembang maksimal dan siap menghadapi masa depan.</p>
            <h2>Visi</h2>
            <p>Menjadikan Lembaga Pendidikan Islam Yang Unggul Dalam Menyiapkan Generasi Berakhlakul Karimah, Cerdas, Ramah Lingkungan, Berwawasan Global, Bernalar Kritis Dan Berbasis Teknologi Yang Berpegang Teguh Pada Nilai-Nilai Keislaman</p>
            <h2>Misi</h2>
            <ul>
            <li>Menyelenggarakan Pendidikan Yang Berorientasi Kepada Akhlakul Karimah</li>
            <li>Mewujudukan Sumber Daya Guru Yang Berkualitas Secara Optimal.</li>
            <li>Menyelenggarakan Kegiatan Pembelajaran Yang Aktif, Kreatif, Inovatif Dan Komunikatif</li>
            <li>Memotivasi Peserta Didik Untuk Berprestasi Dan Memiliki Daya Saing Global</li>
            <li>Menciptakan Lingkungan Sekolah Yang Asri, Aman, Nyaman, Ramah Dan Kondusif Untuk Proses Belajar Mengajar Yang Efektif</li>
            <li>Membangun Jejaring Kerjasama Dengan Lembaga Lain Di Dalam Dan Luar Negeri Untuk Memperluas Wawasan Peserta Didik</li>
            <li>Memberikan Pendidikan Yang Berorientasi Pada Keterampilan Hidup Peserta Didik</li>
            </ul>
            <h2>Motto</h2>
            <p>Sekolah Para Juara, Ramah Anak, Multiple Intteligence Dan Berkarakter Islami</p>
            <h2>Tiara Aksara Values</h2>
            <h3>Beriman &amp; Bertaqwa Kepada Tuhan yang Maha Esa</h3>
            <p>Menanamkan nilai keimanan dan ketakwaan sejak dini melalui pembiasaan ibadah, pengenalan ajaran agama, serta sikap taat kepada Allah SWT dalam kehidupan sehari-hari.</p>
            <h3>Akhlakul Karimah</h3>
            <p>Membentuk karakter anak yang berakhlak mulia, sopan, jujur, dan bertanggung jawab dalam bersikap, bertutur kata, serta berinteraksi dengan sesama.</p>
            <h3>Cinta Tanah Air</h3>
            <p>Menumbuhkan rasa bangga dan cinta terhadap bangsa Indonesia melalui pengenalan budaya, nilai kebangsaan, serta sikap menghargai keberagaman.</p>
            <h3>Sehat Jiwa Dan Raga</h3>
            <p>Mendorong keseimbangan antara kesehatan fisik dan mental melalui kegiatan positif, pembiasaan hidup bersih dan sehat, serta lingkungan belajar yang menyenangkan.</p>
            <h3>Penalaran Kritis, Kreatif, Inovatif Dan Komunikatif</h3>
            <p>Melatih anak untuk berpikir kritis, berani berpendapat, kreatif dalam berkarya, serta mampu berkomunikasi dengan baik dan percaya diri.</p>
            <h3>Berwawasan Global</h3>
            <p>Mempersiapkan peserta didik agar terbuka terhadap perkembangan dunia, mampu beradaptasi, serta memiliki sikap toleran dalam pergaulan global.</p>
            <h3>Mandiri</h3>
            <p>Membiasakan anak untuk bertanggung jawab atas diri sendiri, berani mengambil keputusan, serta tidak bergantung pada orang lain dalam aktivitas sehari-hari.</p>
            <h3>Ukhuwah Islamiyah</h3>
            <p>Menumbuhkan rasa persaudaraan sesama muslim melalui sikap saling menghormati, tolong-menolong, dan menjaga kebersamaan dalam lingkungan sekolah.</p>
            <h2>Sejarah Singkat</h2>
            <p>Yayasan Lembaga Islam Tiara Aksara, didirikan pada tanggal 25 April 1997 bertepatan dengan 18 Djulhijjah 1417 H, berawal dari sebuah TPA (Taman Pendidikan Al-Qur’an) yang berada di sebuah Majlis Taklim Nurul Huda, Kp Gebang, Sangiang Jaya, Periuk.</p>
            <p>Pada awal pendirian, Tiara Aksara diisi oleh belasan siswa yang terdiri dari keluarga, kerabat, saudara dan juga tetangga sekitar Kp Gebang.</p>
            <p>Abah H. Yusuf dan Ibu Hj. Rodhiyah selaku orang tua melihat potensi besar anak bungsunya, Abah Saiful Milah sebagai pendidik yang potensial dalam pendidikan dan pengajaran.</p>
            <p>Dengan disekolahkanya beliau di Pondok Pesantren Daar el-Qolam Gintung, Jayanti, Tangerang, dilanjutkan dengan mengenyam pendidikan tinggi di Fakultas Tarbiyah Universitas Islam Djakarta yang saat itu bernama (UID), menjadi bukti kuat bahwa beliau sudah dipersiapkan dalam dunia pendidikan.</p>
            <p>Semasa kuliah di Fakultas Tarbiyah, Abah Saiful Milah dikenal aktif di Pusat Ibu Kota, di usia mudanya beliau sudah menjadi seorang aktivis organisasi, pendakwah di berbagai masjid, serta tokoh pemuda di dunia akademik.</p>
            <p>Di tengah aktifitasnya di ibu kota, Abah Saiful Milah mendapatkan amanah dari orang tua: ‘Nak, sudah jangan lama-lama di jakarta, pulang, bakti dan dirikan sekolah’. Amanah orang tua tersebut menjadi penguat Abah Saiful Milah untuk meninggalkan semua aktifitas yang ada dan membangun kampung halamannya sendiri.</p>
            <p>Dalam proses pemberiaan nama sekolah yang mencerminkan identitas, visi, misi, serta nilai - nilai, dipilihlah nama “Tiara Aksara” yang menjadi repersentasi dari cita-cita luhur orang tua. Tiara Aksara mempunyai makna yaitu mahkota ilmu yang diharapkan menjadi simbol kemuliaan bagi orang-orang yang menuntut ilmu di dalamnya (rosikh fil ‘ilmi wa tafaqquh fid din).</p>
            <p>Berkat ridho dan do’a dari orang tua, serta kemauan dan tekad yang kuat dari Abah Saiful Milah, Tiara Aksara dimudahkan oleh Allah Swt dalam menjalankan proses pendirian dengan segala ujian dan tantangan yang dihadapinya.</p>
            <p>Selama 28 tahun pengabdiannya, Abah Saiful Milah telah membangun 5 institusi pendidikan di Tiara Aksara, TKQ dan SMPIT pada tahun 1997, TKIT pada tahun 1998, SDIT pada tahun 1999 dan SMK pada tahun 2003.</p>
            <p>Alhamdulillah selama 28 tahun mengabdi, Tiara Aksara sudah meluluskan ribuan alumni yang berkiprah di berbagai lembaga dan lapisan masyarakat. Hingga saat ini, sekolah Tiara Aksara terus berkomitmen untuk memberikan pendidikan yang unggul dalam aspek akademik dan spiritual, serta berperan aktif dalam mencetak generasi yang disiplin, cerdas, berdedikasi bagi agama, bangsa, dan negara.</p>
            HTML;
    }

    private static function curriculumBody(): string
    {
        return <<<'HTML'
            <p>Di Tiara Aksara, kami menggabungkan Kurikulum Nasional dengan pendidikan Islami lengkap dengan pembiasaan keagamaan. Siswa belajar hafalan Al-Qur’an, shalat berjamaah, tilawah, sambil ikut berbagai kegiatan seru seperti olahraga, seni, dan kepemimpinan. Hasilnya, mereka tumbuh menjadi cerdas, kreatif, berakhlak mulia, dan siap menghadapi masa depan.</p>
            <h2>Kurikulum di Tiara Aksara</h2>
            <p>Kurikulum disusun untuk menghadirkan pendidikan yang seimbang antara akademik, keislaman, dan pengembangan karakter. Kami menggunakan Kurikulum Nasional (Kurikulum Merdeka) yang dipadukan dengan kurikulum khas Islami, sehingga setiap siswa tidak hanya unggul dalam pengetahuan umum, tetapi juga kuat dalam iman dan akhlak.</p>
            <h3>Kurikulum Nasional</h3>
            <ul>
            <li>Mengacu pada standar pendidikan pemerintah.</li>
            <li>Membekali siswa dengan keterampilan abad 21: literasi, numerasi, kreativitas, dan kolaborasi.</li>
            <li>Pembelajaran aktif dan menyenangkan sesuai tahap perkembangan anak.</li>
            </ul>
            <h3>Kurikulum Khas Islami</h3>
            <ul>
            <li>Tahfidzul Qur’an dengan target hafalan sesuai jenjang pendidikan.</li>
            <li>Pembiasaan Keagamaan: shalat berjamaah, tilawah harian, dzikir, doa-doa, serta akhlak Islami dalam keseharian.</li>
            <li>Pelajaran Diniyah: bahasa Arab, fiqih, aqidah, dan sirah nabawiyah.</li>
            <li>Pembentukan Karakter Islami: melalui kegiatan mentoring, halaqah, dan teladan dari guru.</li>
            </ul>
            <h2>Program Pembelajaran Tiara Aksara</h2>
            <p>Pembelajaran dirancang komprehensif agar siswa berkembang akademik, spiritual, dan karakter. Program kami menekankan keseimbangan antara ilmu pengetahuan dan nilai-nilai Islami, sehingga siswa siap menghadapi tantangan di sekolah maupun kehidupan.</p>
            <h3>Program Akademik</h3>
            <ul>
            <li>Mata pelajaran inti sesuai jenjang pendidikan (TKQ, TKIT, SDIT, SMPIT, SMK).</li>
            <li>Kelas bilingual dan metode belajar aktif untuk menumbuhkan kreativitas dan kemampuan berpikir kritis.</li>
            </ul>
            <h3>Program Tahfidz &amp; Keagamaan</h3>
            <ul>
            <li>Hafalan Al-Qur’an sesuai target jenjang.</li>
            <li>Pembiasaan ibadah harian: shalat berjamaah, tilawah, dzikir, doa-doa.</li>
            <li>Pelajaran diniyah: fiqih, aqidah, sirah, dan bahasa Arab.</li>
            </ul>
            <h3>Program Ekstrakurikuler &amp; Pengembangan Karakter</h3>
            <ul>
            <li>Kegiatan olahraga, seni, pramuka, robotics, renang, dan lain-lain.</li>
            <li>Program leadership, study tour, bakti sosial, dan mentoring karakter.</li>
            </ul>
            <h3>Program Khusus</h3>
            <ul>
            <li>Bimbingan belajar tambahan, remedial, dan pengembangan minat bakat.</li>
            <li>Persiapan karier bagi siswa SMK.</li>
            </ul>
            <p>Dengan program-program ini, Tiara Aksara memastikan siswa tidak hanya pintar secara akademik, tetapi juga berakhlak mulia, kreatif, dan percaya diri.</p>
            HTML;
    }
}
