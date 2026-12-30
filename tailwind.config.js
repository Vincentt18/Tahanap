import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                brand: { DEFAULT: '#123f42', dark: '#0d3032', light: '#1f5a58', soft: '#eaf2ef', line: '#d5e5e0' },
                gold: { DEFAULT: '#c57d2a', dark: '#955413', darker: '#7a430e', light: '#f0c37f' },
                ink: '#17383a',
                body: '#40575a',
                muted: '#52676a',
                faint: '#76878a',
                line: { DEFAULT: '#e7e2d7', soft: '#eeeae2' },
                field: '#cfc9bc',
                cream: '#f7f5ef',
                paper: '#fffefa',
                sand: '#f2e8d7',
                good: { DEFAULT: '#24543e', soft: '#eaf4ed', line: '#bfd8cc' },
                warn: { DEFAULT: '#76501d', soft: '#fbf4e8', line: '#ecd3a6' },
                danger: { DEFAULT: '#8b3c2c', soft: '#fff0ec', line: '#e2b9ae' },
            },
            fontSize: {
                xs: ['0.8125rem', '1.25rem'],
                sm: ['0.9375rem', '1.4rem'],
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
