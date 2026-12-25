import { Award, Backpack, BookHeart, BookMarked, Brain, CalendarDays, Factory, GraduationCap, Handshake, HeartHandshake, Landmark, MapPin, MoonStar, Target, Users, Waves } from 'lucide-react';
import { describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { units } from '@/data/units';
import { ikonDaftar } from './ikon';

describe('ikonDaftar', () => {
    it('memilih ikon sesuai isi judul', () => {
        expect(ikonDaftar(['Didampingi konsultan pendidikan', 'Terakreditasi A', 'Guru kompeten', 'Lokasi strategis']))
            .toEqual([Handshake, Award, Users, MapPin]);
        expect(ikonDaftar(['Kurikulum Nasional', 'Kurikulum Khas Islami', 'Program Akademik', 'Program Khusus']))
            .toEqual([Landmark, BookHeart, GraduationCap, Target]);
    });

    it('label angka mendapat ikon sesuai artinya', () => {
        expect(ikonDaftar(['Siswa aktif', 'Guru & tenaga kependidikan', 'Alumni', 'MoU perusahaan mitra']))
            .toEqual([Backpack, Users, GraduationCap, Handshake]);
    });

    it('butir pita keunggulan mendapat ikon sesuai isinya', () => {
        expect(ikonDaftar(site.ribbon))
            .toEqual([BookMarked, Brain, Award, MoonStar, Factory, HeartHandshake, Waves, CalendarDays]);
    });

    it('tiap butir dalam satu daftar mendapat ikon berbeda', () => {
        const daftar = [site.reasons, site.curriculum, ...units.flatMap((u) => [u.pillars, u.programs])];

        for (const items of daftar) {
            expect(new Set(ikonDaftar(items.map((item) => item.t))).size).toBe(items.length);
        }
    });

    it('judul yang tidak dikenali tetap mendapat ikon yang berbeda-beda', () => {
        expect(new Set(ikonDaftar(['Zzz', 'Yyy', 'Xxx'])).size).toBe(3);
    });
});
