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
                // SIPS Sawit Design System Colors
                "primary": "#00603a",
                "on-primary": "#ffffff",
                "primary-container": "#1f7a4f",
                "on-primary-container": "#aeffcc",
                "primary-fixed": "#9ef5c0",
                "primary-fixed-dim": "#82d8a5",
                "on-primary-fixed": "#002111",
                "on-primary-fixed-variant": "#005231",

                "secondary": "#416656",
                "on-secondary": "#ffffff",
                "secondary-container": "#c3ecd7",
                "on-secondary-container": "#476c5b",
                "secondary-fixed": "#c3ecd7",
                "secondary-fixed-dim": "#a7cfbb",
                "on-secondary-fixed": "#002115",
                "on-secondary-fixed-variant": "#294e3f",

                "tertiary": "#4d5551",
                "on-tertiary": "#ffffff",
                "tertiary-container": "#656d69",
                "on-tertiary-container": "#e7efea",
                "tertiary-fixed": "#dce4df",
                "tertiary-fixed-dim": "#c0c8c4",
                "on-tertiary-fixed": "#161d1a",
                "on-tertiary-fixed-variant": "#414845",

                "surface": "#e8ffef",
                "surface-dim": "#c8e0d0",
                "surface-bright": "#e8ffef",
                "surface-variant": "#d0e8d8",
                "surface-container-lowest": "#ffffff",
                "surface-container-low": "#e1f9e9",
                "surface-container": "#dcf4e4",
                "surface-container-high": "#d6eede",
                "surface-container-highest": "#d0e8d8",
                "surface-tint": "#066c43",

                "on-surface": "#0b1f16",
                "on-surface-variant": "#3f4942",
                "inverse-surface": "#20352a",
                "inverse-on-surface": "#dff7e6",
                "inverse-primary": "#82d8a5",

                "background": "#e8ffef",
                "on-background": "#0b1f16",
                "outline": "#6f7a71",
                "outline-variant": "#bec9bf",

                "error": "#ba1a1a",
                "on-error": "#ffffff",
                "error-container": "#ffdad6",
                "on-error-container": "#93000a",

                // Aksen Khusus Sawit
                "sawit-green": "#1F7A4F",
                "sawit-forest": "#12382A",
                "sawit-leaf": "#5DB07A",
                "sawit-ivory": "#F6F7F2",
                "sawit-dark": "#12261C",
                "sawit-muted": "#5D7066",
                "sawit-gold": "#D98E04",
                "sawit-orange": "#C8531A",
            },
            spacing: {
                "space-xs": "0.25rem",
                "space-sm": "0.5rem",
                "space-md": "1rem",
                "space-lg": "1.5rem",
                "space-xl": "2rem",
                "margin": "2rem",
                "margin-mobile": "1rem",
                "gutter": "1.5rem",
                "gutter-mobile": "1rem",
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
