import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
            colors: {
                // ── SIPS Sawit Core Design Tokens (Final) ──
                primary: {
                    DEFAULT: '#1F7A4F',
                    hover: '#186340',
                    soft: '#E2F2E9',
                },
                deep: '#12382A',
                canvas: '#F3F6F4',
                surface: '#FFFFFF',
                border: '#DFE7E2',
                ink: {
                    DEFAULT: '#12261C',
                    muted: '#5D7066',
                },
                'table-head': '#F3F6F4',
                'row-hover': '#F8FAF9',

                // ── Semantic Status Tokens (Uniform) ──
                status: {
                    success: '#1F7A4F',
                    'success-bg': '#E2F2E9',
                    warning: '#A8670A',
                    'warning-bg': '#FCEFD3',
                    danger: '#B83232',
                    'danger-bg': '#FBE4E4',
                    neutral: '#5D7066',
                    'neutral-bg': '#F3F6F4',
                },

                // ── Public / Landing & Chart Accents ──
                'sawit-green': '#1F7A4F',
                'sawit-forest': '#12382A',
                'sawit-leaf': '#5DB07A',
                'sawit-ivory': '#F6F7F2',
                'sawit-dark': '#12261C',
                'sawit-muted': '#5D7066',
                'sawit-gold': '#D98E04',
                'sawit-orange': '#C8531A',

                // ── Transition Aliases (Mapped to Final Tokens for Un-migrated Views) ──
                'on-primary': '#FFFFFF',
                'primary-container': '#1F7A4F',
                'on-primary-container': '#E2F2E9',
                'primary-fixed': '#E2F2E9',
                'primary-fixed-dim': '#5DB07A',
                'on-primary-fixed': '#12261C',
                'on-primary-fixed-variant': '#12382A',
                secondary: '#12382A',
                'on-secondary': '#FFFFFF',
                'secondary-container': '#E2F2E9',
                'on-secondary-container': '#1F7A4F',
                'secondary-fixed': '#E2F2E9',
                'secondary-fixed-dim': '#5DB07A',
                'on-secondary-fixed': '#12261C',
                'on-secondary-fixed-variant': '#12382A',
                tertiary: '#5D7066',
                'on-tertiary': '#FFFFFF',
                'tertiary-container': '#5D7066',
                'on-tertiary-container': '#F3F6F4',
                'tertiary-fixed': '#F3F6F4',
                'tertiary-fixed-dim': '#DFE7E2',
                'on-tertiary-fixed': '#12261C',
                'on-tertiary-fixed-variant': '#5D7066',
                'surface-dim': '#DFE7E2',
                'surface-bright': '#F3F6F4',
                'surface-variant': '#DFE7E2',
                'surface-container-lowest': '#FFFFFF',
                'surface-container-low': '#F3F6F4',
                'surface-container': '#F3F6F4',
                'surface-container-high': '#E2F2E9',
                'surface-container-highest': '#DFE7E2',
                'surface-tint': '#1F7A4F',
                'on-surface': '#12261C',
                'on-surface-variant': '#5D7066',
                'inverse-surface': '#12382A',
                'inverse-on-surface': '#E2F2E9',
                'inverse-primary': '#5DB07A',
                background: '#F3F6F4',
                'on-background': '#12261C',
                outline: '#5D7066',
                'outline-variant': '#DFE7E2',
                error: '#B83232',
                'on-error': '#FFFFFF',
                'error-container': '#FBE4E4',
                'on-error-container': '#B83232',
            },

            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', ...defaultTheme.fontFamily.sans],
            },

            fontSize: {
                'display-lg': ['36px', { lineHeight: '44px', fontWeight: '700', letterSpacing: '-0.02em' }],
                'headline-lg': ['28px', { lineHeight: '36px', fontWeight: '700', letterSpacing: '-0.015em' }],
                'headline-md': ['22px', { lineHeight: '30px', fontWeight: '600', letterSpacing: '-0.01em' }],
                'headline-sm': ['18px', { lineHeight: '26px', fontWeight: '600' }],
                'body-lg': ['16px', { lineHeight: '24px', fontWeight: '400' }],
                'body-md': ['14px', { lineHeight: '20px', fontWeight: '400' }],
                'body-sm': ['13px', { lineHeight: '18px', fontWeight: '400' }],
                'label-lg': ['14px', { lineHeight: '20px', fontWeight: '600' }],
                'label-md': ['12px', { lineHeight: '16px', fontWeight: '600', letterSpacing: '0.02em' }],
                'label-sm': ['11px', { lineHeight: '14px', fontWeight: '600', letterSpacing: '0.04em' }],
            },

            borderRadius: {
                card: '12px',
                control: '8px',
                inner: '8px',
            },

            boxShadow: {
                'level-2': '0 4px 16px -2px rgba(18, 38, 28, 0.06), 0 2px 6px -1px rgba(18, 38, 28, 0.04)',
                'level-3': '0 16px 36px -4px rgba(18, 38, 28, 0.12)',
                'focus-ring': '0 0 0 3px rgba(31, 122, 79, 0.12)',
            },

            spacing: {
                sidebar: '260px',
                'space-xs': '0.25rem',
                'space-sm': '0.5rem',
                'space-md': '1rem',
                'space-lg': '1.5rem',
                'space-xl': '2rem',
                margin: '2rem',
                'margin-mobile': '1rem',
                gutter: '1.5rem',
                'gutter-mobile': '1rem',
            },

            maxWidth: {
                content: '1600px',
            },
        },
    },

    plugins: [forms],
};
