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
            colors: {
                'brand-navy': 'var(--brand-navy)',
                'brand-emerald': 'var(--brand-emerald)',
                'brand-bright': 'var(--brand-bright)',
                'brand-white': 'var(--brand-white)',
                'brand-light': 'var(--brand-light)',
                'brand-slate': 'var(--brand-slate)',
                'brand-action': 'var(--brand-action)',
                'brand-border': 'var(--brand-border)',
                'brand-tint': 'var(--brand-tint)',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
