import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Instrument Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Palette taken from the company's public site CSS (blue #0066cc, ink, navy, soft greys)
                brand: {
                    DEFAULT: '#0066cc',
                    deep: '#005bb8',
                    bright: '#4aa8ff',
                    50: '#f3f7fc',
                    100: '#e6f0fb',
                    200: '#dbe8f6',
                },
                ink: '#111827',
                navy: { DEFAULT: '#0a1628', 800: '#0b1b2b', 700: '#22314a' },
                mute: '#5c6d86',
                line: '#dbe2ea',
                soft: '#f3f7fc',
            },
            boxShadow: {
                card: '0 1px 2px rgba(10,22,40,.04), 0 8px 24px -12px rgba(10,22,40,.12)',
            },
        },
    },

    plugins: [forms],
};
