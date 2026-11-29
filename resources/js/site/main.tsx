import '../../css/site.css';

import '@fontsource/marcellus/400.css';
import '@fontsource/plus-jakarta-sans/400.css';
import '@fontsource/plus-jakarta-sans/600.css';
import '@fontsource/amiri/400.css';

import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';

function App() {
    return (
        <main className="min-h-screen bg-paper font-sans text-ink">
            <div className="mx-auto max-w-3xl px-6 py-24">
                <p className="font-display text-xs uppercase tracking-[0.2em] text-brand">
                    Yayasan Sekolah Islam Tiara Aksara
                </p>
                <h1 className="mt-4 font-display text-4xl text-brand md:text-6xl">Tiara Aksara</h1>
                <p className="mt-6 max-w-prose text-muted">
                    Kerangka situs publik aktif. Portal dan halaman unit dipindahkan dari prototipe v5.1 pada T-024.
                </p>
                <p className="mt-8 border-t border-line pt-4 text-xs text-muted">
                    Entry Vite <code className="font-mono">site</code> — T-002.
                </p>
            </div>
        </main>
    );
}

const container = document.getElementById('site-root');

if (container !== null) {
    createRoot(container).render(
        <StrictMode>
            <App />
        </StrictMode>,
    );
}
