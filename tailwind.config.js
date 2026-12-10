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
                'brand-navy-secondary': 'var(--brand-navy-secondary)',
                'brand-primary': 'var(--brand-primary)',
                'brand-primary-hover': 'var(--brand-primary-hover)',
                'brand-accent': 'var(--brand-accent)',
                'brand-tint': 'var(--brand-tint)',
                'brand-subtle': 'var(--brand-subtle)',
                'brand-light': 'var(--brand-light)',
                'brand-white': 'var(--brand-white)',
                'brand-border': 'var(--brand-border)',
                'brand-slate': 'var(--brand-slate)',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
