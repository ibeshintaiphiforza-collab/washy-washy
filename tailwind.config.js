import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Palet brand Washy Washy — jangan hardcode hex di Blade, pakai token ini.
                navy: {
                    DEFAULT: '#102A43',
                    700: '#1B3A57',
                    900: '#0A1D2E',
                },
                teal: {
                    DEFAULT: '#168C8C',
                    600: '#127676',
                    50: '#E8F4F4',
                },
                bg: '#F5F7FA',
                surface: '#FFFFFF',
            },
            boxShadow: {
                // Hanya dua tingkat bayangan supaya tampilan tetap tenang.
                soft: '0 1px 2px 0 rgb(16 42 67 / 0.05)',
                card: '0 1px 3px 0 rgb(16 42 67 / 0.08), 0 1px 2px -1px rgb(16 42 67 / 0.06)',
            },
        },
    },

    plugins: [forms],
};
