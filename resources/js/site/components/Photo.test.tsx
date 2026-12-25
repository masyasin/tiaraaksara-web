import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { site } from '@/data/site';
import { responsiveImage } from '@/test/data';
import { Photo } from './Photo';

const T = site.portalTheme;

describe('Photo dengan data media library', () => {
    it('memakai src, srcset, sizes, width, height, dan alt dari data', () => {
        const image = responsiveImage('kolam');
        render(<Photo image={image} alt="Cadangan" theme={T} sizes="380px" />);

        const img = screen.getByRole('img', { name: 'Alt kolam' });
        expect(img).toHaveAttribute('src', image.src);
        expect(img).toHaveAttribute('srcset', image.srcset);
        expect(img).toHaveAttribute('sizes', '380px');
        expect(img).toHaveAttribute('width', '1600');
        expect(img).toHaveAttribute('height', '1200');
    });

    it('lqip menjadi latar sementara, kecuali untuk foto potong (latarnya tembus pandang)', () => {
        const image = { ...responsiveImage('kolam'), lqip: 'data:image/webp;base64,UklGRg==' };
        const { rerender } = render(<Photo image={image} alt="Cadangan" theme={T} />);

        expect(screen.getByRole('img').style.backgroundImage).toContain('data:image/webp;base64,UklGRg==');

        rerender(<Photo image={image} alt="Cadangan" theme={T} cutout />);
        expect(screen.getByRole('img').style.backgroundImage).toBe('');
    });

    // Foto tertanam di kode tidak dipakai lagi (rancangan §8): tanpa unggahan, placeholder.
    it('image null atau tidak ada: placeholder bernama, tanpa berkas bawaan', () => {
        const { container, rerender } = render(<Photo image={null} alt="Kolam renang" theme={T} />);

        expect(screen.getByRole('img', { name: 'Kolam renang (foto menyusul)' })).toBeInTheDocument();
        expect(container.querySelector('img')).toBeNull();

        rerender(<Photo alt="Kolam renang" theme={T} />);
        expect(container.querySelector('img')).toBeNull();
    });
});
