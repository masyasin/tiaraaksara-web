/**
 * Jadwal tampil pengumuman. Diperiksa di peramban karena halaman di-cache
 * 24 jam (BR-010); tanggalnya WIB, bukan tanggal perangkat pengunjung.
 */
import type { Schedule } from '@/types/page-data';

const wib = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' });

/** Tanggal WIB hari ini, `YYYY-MM-DD`. */
export const todayWib = (): string => wib.format(new Date());

export const isRunning = ({ startsOn, endsOn }: Schedule, today = todayWib()): boolean =>
    (!startsOn || startsOn <= today) && (!endsOn || today <= endsOn);
