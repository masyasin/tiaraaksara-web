import { useState, type CSSProperties } from 'react';
import { Download } from 'lucide-react';
import { useInstall } from '@/lib/pwa';

/** Tombol "Pasang aplikasi" (ADR-008). Tidak tampil bila peramban tak bisa memasang atau sudah terpasang. */
export function InstallApp({ className = '', style }: { className?: string; style?: CSSProperties }) {
    const { state, install } = useInstall();
    const [help, setHelp] = useState(false);

    if (state === 'hidden') return null;

    const ios = state === 'ios';

    return (
        <div className={className} style={style}>
            <button type="button" className="btn btn-line gap-2" aria-expanded={ios ? help : undefined} onClick={ios ? () => setHelp((v) => !v) : install}>
                <Download size={18} aria-hidden />
                Pasang aplikasi
            </button>
            {ios && help && <p className="mt-3 max-w-[34ch] text-[15px] leading-relaxed text-ink/70">Di Safari, ketuk Bagikan, lalu Tambah ke Layar Utama.</p>}
        </div>
    );
}
