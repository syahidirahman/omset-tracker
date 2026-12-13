import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: 'rgb(var(--bg-canvas) / <alpha-value>)',
                surface: 'rgb(var(--bg-surface) / <alpha-value>)',
                subtle: 'rgb(var(--bg-subtle) / <alpha-value>)',
                ink: {
                    DEFAULT: 'rgb(var(--ink-primary) / <alpha-value>)',
                    secondary: 'rgb(var(--ink-secondary) / <alpha-value>)',
                    muted: 'rgb(var(--ink-muted) / <alpha-value>)',
                },
                line: {
                    DEFAULT: 'rgb(var(--border-subtle) / <alpha-value>)',
                    strong: 'rgb(var(--border-strong) / <alpha-value>)',
                },
                accent: {
                    DEFAULT: 'rgb(var(--accent) / <alpha-value>)',
                    hover: 'rgb(var(--accent-hover) / <alpha-value>)',
                    soft: 'rgb(var(--accent-soft) / <alpha-value>)',
                },
                danger: {
                    DEFAULT: 'rgb(var(--danger) / <alpha-value>)',
                    soft: 'rgb(var(--danger-soft) / <alpha-value>)',
                },
                warning: {
                    DEFAULT: 'rgb(var(--warning) / <alpha-value>)',
                    soft: 'rgb(var(--warning-soft) / <alpha-value>)',
                },
            },
        },
    },

    plugins: [forms],
};
