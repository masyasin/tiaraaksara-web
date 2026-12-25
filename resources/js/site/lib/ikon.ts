import {
    Award, Backpack, BookHeart, BookMarked, BookOpenCheck, Brain, Briefcase, Building2, CalendarDays, Calculator, Compass, Factory,
    FlaskConical, GraduationCap, HandHeart, Handshake, HeartHandshake, Landmark, Languages, Leaf, Lightbulb, MapPin, MonitorSmartphone,
    MoonStar, Palette, PencilRuler, Puzzle, ShieldCheck, Sparkles, Sprout, Target, Tent, Trophy, Users, Volleyball, Waves, type LucideIcon,
} from 'lucide-react';

/**
 * Judul butir diisi admin, jadi ikonnya ditebak dari kata kuncinya. Urutan
 * berarti: aturan yang lebih khusus lebih dulu ("Kurikulum Khas Islami"
 * memakai ikon keislaman, bukan ikon kurikulum).
 */
const ATURAN: [RegExp, LucideIcon][] = [
    [/konsultan|pendampingan/, Handshake],
    [/akreditasi/, Award],
    [/konseling/, HeartHandshake],
    [/guru|ustad|musyrif/, Users],
    [/unggul/, Sparkles],
    [/lokasi|strategis/, MapPin],
    [/bersih|nyaman|lingkungan/, Leaf],
    [/fasilitas|sarana|gedung/, Building2],
    [/ekstra|olahraga/, Volleyball],
    [/ibadah|shalat|salat|qiyam|doa/, MoonStar],
    [/tahfi|hafal|hijaiyah|tilawah|tahsin|halaqah|qur/, BookMarked],
    [/islami|diniyah|dirasah|kitab|agama/, BookHeart],
    [/nasional/, Landmark],
    [/bahasa|muhadharah/, Languages],
    [/akademik/, GraduationCap],
    [/khusus/, Target],
    [/intelligence|kecerdasan/, Brain],
    [/sains|laboratorium/, FlaskConical],
    [/desain|seni/, Palette],
    [/komputer|jaringan|digital/, MonitorSmartphone],
    [/akuntansi|bank|mart/, Calculator],
    [/kelas industri/, Factory],
    [/kantor|industri|prakerin|karier|kerja/, Briefcase],
    [/ramah anak/, HeartHandshake],
    [/renang|kolam/, Waves],
    [/sejak|berdiri/, CalendarDays],
    [/kurikulum/, BookOpenCheck],
    [/adab|akhlak|karakter/, HandHeart],
    [/pemimpin|osis/, Compass],
    [/prestasi|minat|bakat/, Trophy],
    [/outing|tour|kunjungan/, Tent],
    [/sehat/, ShieldCheck],
    [/main|ceria|cooking/, Puzzle],
    [/mandiri/, Sprout],
    [/siap|pra-/, PencilRuler],
    [/kampus|kuliah/, GraduationCap],
    // Label kartu angka. Di urutan akhir agar tidak menggeser ikon daftar lain.
    [/siswa|santri|murid/, Backpack],
    [/alumni|lulusan/, GraduationCap],
    [/\bmou\b|mitra/, Handshake],
];

/** Untuk judul yang tidak cocok dengan kata kunci mana pun. */
const CADANGAN: LucideIcon[] = [Lightbulb, Sparkles, Sprout, Compass, Target, Puzzle, Palette, BookOpenCheck, Trophy, Award, Leaf, HandHeart];

/** Satu ikon per butir, tidak berulang dalam satu daftar. */
export function ikonDaftar(judul: string[]): LucideIcon[] {
    const dipakai = new Set<LucideIcon>();

    return judul.map((teks) => {
        const kata = teks.toLowerCase();
        const ikon = ATURAN.find(([pola, calon]) => pola.test(kata) && !dipakai.has(calon))?.[1]
            ?? CADANGAN.find((calon) => !dipakai.has(calon))
            ?? Lightbulb;
        dipakai.add(ikon);

        return ikon;
    });
}
