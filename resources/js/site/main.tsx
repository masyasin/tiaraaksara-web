import '../../css/site.css';

import '@fontsource/plus-jakarta-sans/400.css';
import '@fontsource/plus-jakarta-sans/500.css';
import '@fontsource/plus-jakarta-sans/600.css';
import '@fontsource/plus-jakarta-sans/700.css';
import '@fontsource/amiri/400.css';

import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';

import App from './App';
import { captureInstallPrompt, registerServiceWorker } from './lib/pwa';

// ADR-008. Service worker hanya untuk build: di dev ia akan menahan berkas lama.
captureInstallPrompt();
if (import.meta.env.PROD) registerServiceWorker();

// 07 §6: `.js` di <html> mengaktifkan state awal `.reveal` (tersembunyi lalu
// muncul). Tanpa kelas ini (JS gagal dimuat), `.reveal` tidak pernah
// tersembunyi — konten tetap terlihat, bukan rusak.
document.documentElement.classList.add('js');

const container = document.getElementById('site-root');

if (container !== null) {
    createRoot(container).render(
        <StrictMode>
            <App />
        </StrictMode>,
    );
}
