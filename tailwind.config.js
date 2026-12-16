import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/**
 * SIPERAN — gabungan konfigurasi lama + design token desain baru ("Denah yang bisa disentuh").
 *
 * Catatan font:
 *  - `font-sans` TETAP Figtree karena halaman login/auth (tampilan lama) memakainya.
 *  - Desain baru memakai `font-body` (Plus Jakarta Sans) dan `font-display` (Bricolage Grotesque),
 *    dipasang di layout baru lewat kelas `.siperan-ui` (lihat resources/css/app.css).
 */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                body: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Warna utama: Biru Kapur
                brand: {
                    50: '#EEF1FF',
                    100: '#DDE3FF',
                    200: '#BCC6FF',
                    300: '#8F9CF5',
                    400: '#6070E8',
                    500: '#4456DD',
                    600: '#3346D3', // utama
                    700: '#2837AE',
                    800: '#1F2A8A', // warna sisi timbul (extrusion)
                    900: '#18206A',
                },
                ink: {
                    DEFAULT: '#1B2238',
                    soft: '#4A5372',
                    muted: '#5F6786', // 5,6:1 di atas putih (WCAG AA)
                },
                paper: {
                    DEFAULT: '#EEF2F8',
                    line: '#DCE3EF',
                },

                // Alias status ruangan — selalu dipasangkan dengan TEKS + IKON
                status: {
                    tersedia: colors.emerald, // Hijau  : Tersedia
                    jadwal: colors.rose,      // Merah  : Terisi Jadwal
                    dipesan: colors.amber,    // Kuning : Sudah Dipesan
                    blokir: colors.slate,     // Abu-abu: Tidak Tersedia / Diblokir / Nonaktif
                },
            },

            borderRadius: {
                tile: '0.875rem',   // ubin ruangan & tombol
                panel: '1.25rem',   // kartu & modal
            },

            // Token kedalaman 3D. Warna sisi timbul diambil dari CSS var --extrude per komponen.
            boxShadow: {
                'extrude-sm': '0 2px 0 0 var(--extrude, #C9D2E3)',
                extrude: '0 4px 0 0 var(--extrude, #C9D2E3)',
                'extrude-lg': '0 6px 0 0 var(--extrude, #C9D2E3), 0 22px 40px -18px rgb(27 34 56 / 0.35)',
                pressed: '0 1px 0 0 var(--extrude, #C9D2E3)',
                lift: '0 1px 0 0 #fff inset, 0 18px 40px -20px rgb(27 34 56 / 0.30)',
            },

            backgroundImage: {
                // Latar kertas berpetak (denah)
                grid: 'linear-gradient(#DCE3EF 1px, transparent 1px), linear-gradient(90deg, #DCE3EF 1px, transparent 1px)',
            },
            backgroundSize: {
                'grid-28': '28px 28px',
            },

            keyframes: {
                'tile-pop': {
                    '0%': { transform: 'translateY(8px)', opacity: '0' },
                    '100%': { transform: 'translateY(0)', opacity: '1' },
                },
            },
            animation: {
                'tile-pop': 'tile-pop 420ms cubic-bezier(.2,.8,.2,1) both',
            },
        },
    },

    plugins: [forms],
};
