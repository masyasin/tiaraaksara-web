import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { Portal } from './Portal';

const testimonials = site.testimonials;

afterEach(() => {
    site.testimonials = testimonials;
});

describe('Portal — seksi testimoni', () => {
    it('tampil bila ada testimoni terbit', () => {
        render(<Portal />);

        expect(screen.getByRole('button', { name: 'Testimoni berikutnya' })).toBeInTheDocument();
    });

    // BR-004: testimoni tanpa izin tertulis tetap draft, jadi daftar terbit bisa kosong.
    it('disembunyikan seluruhnya bila belum ada yang terbit', () => {
        site.testimonials = [];

        render(<Portal />);

        expect(screen.queryByRole('button', { name: 'Testimoni berikutnya' })).not.toBeInTheDocument();
        expect(screen.queryByText('1 / 0')).not.toBeInTheDocument();
    });
});
