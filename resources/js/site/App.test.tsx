import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import App from './App';

describe('App', () => {
    it('menampilkan judul halaman', () => {
        render(<App />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('Tiara Aksara');
    });
});
