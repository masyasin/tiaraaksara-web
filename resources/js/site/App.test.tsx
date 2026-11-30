import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import App from './App';

describe('App', () => {
    it('merender Portal di host apex (jsdom default: localhost)', () => {
        render(<App />);

        // Navbar portal menampilkan nama brand default "Tiara Aksara" (Brand,
        // bukan judul hero yang berubah-ubah per copywriting).
        expect(screen.getAllByText('Tiara Aksara').length).toBeGreaterThan(0);
        expect(screen.getByRole('heading', { level: 1 })).toBeInTheDocument();
    });
});
