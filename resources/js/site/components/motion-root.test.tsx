import { render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { MotionRoot, Rise, Stagger } from './motion-root';

afterEach(() => document.documentElement.classList.remove('motion-off'));

const content = (
    <Stagger as="ul">
        <Rise as="li">Satu</Rise>
        <Rise as="li">Dua</Rise>
    </Stagger>
);

describe('MotionRoot', () => {
    it('merender isi sebagai elemen yang diminta, ditandai untuk penyelamat bila pustaka gagal', () => {
        const { container } = render(<MotionRoot>{content}</MotionRoot>);

        expect(screen.getAllByRole('listitem').map((li) => li.textContent)).toEqual(['Satu', 'Dua']);
        expect(container.querySelectorAll('[data-motion]')).toHaveLength(3);
    });

    // Konten tidak boleh tersembunyi bila fitur animasi gagal dimuat (07 §6).
    it('pemuat gagal: <html> diberi kelas motion-off', async () => {
        render(<MotionRoot load={() => Promise.reject(new Error('jaringan'))}>{content}</MotionRoot>);

        await waitFor(() => expect(document.documentElement).toHaveClass('motion-off'));
    });

    it('pemuat berhasil: tanpa kelas motion-off', async () => {
        let loaded = false;
        render(<MotionRoot load={() => import('@/lib/motion-features').then((m) => { loaded = true; return m.default; })}>{content}</MotionRoot>);

        await waitFor(() => expect(loaded).toBe(true));
        expect(document.documentElement).not.toHaveClass('motion-off');
    });
});
