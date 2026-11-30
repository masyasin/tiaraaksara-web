/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/views/site.blade.php',
        './resources/js/site/**/*.{ts,tsx}',
    ],
    theme: {
        extend: {
            colors: {
                paper: 'rgb(var(--paper) / <alpha-value>)',
                ink: 'rgb(var(--ink) / <alpha-value>)',
                muted: 'rgb(var(--muted) / <alpha-value>)',
                line: 'rgb(var(--line) / <alpha-value>)',
                brand: 'rgb(var(--brand) / <alpha-value>)',
                deep: 'rgb(var(--deep) / <alpha-value>)',
                gold: 'rgb(var(--gold) / <alpha-value>)',
                accent: 'rgb(var(--accent) / <alpha-value>)',
                soft: 'rgb(var(--soft) / <alpha-value>)',
                surface: 'rgb(var(--surface) / <alpha-value>)',
                // `ThemeScope` (T-024) menurunkan ini dari theme unit yang
                // sedang tampil: head = deep (judul), tint = brand (aksen).
                head: 'rgb(var(--head) / <alpha-value>)',
                tint: 'rgb(var(--tint) / <alpha-value>)',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['Marcellus', 'ui-serif', 'Georgia', 'serif'],
                arabic: ['Amiri', 'ui-serif', 'serif'],
            },
            keyframes: {
                'accordion-down': {
                    from: { height: '0' },
                    to: { height: 'var(--radix-accordion-content-height)' },
                },
                'accordion-up': {
                    from: { height: 'var(--radix-accordion-content-height)' },
                    to: { height: '0' },
                },
            },
            animation: {
                'accordion-down': 'accordion-down 200ms ease-out',
                'accordion-up': 'accordion-up 200ms ease-out',
            },
        },
    },
    plugins: [],
};
