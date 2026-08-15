/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts,jsx,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Vazirmatn', 'system-ui', 'sans-serif'],
            },
            colors: {
                accent: {
                    DEFAULT: 'oklch(0.52 0.13 255)',
                    hover: 'oklch(0.42 0.13 255)',
                    soft: 'oklch(0.955 0.025 255)',
                    'soft-fg': 'oklch(0.38 0.11 255)',
                    'soft-border': 'oklch(0.85 0.05 255)',
                },
                surface: 'oklch(0.995 0.001 260)',
                muted: 'oklch(0.54 0.015 260)',
                ink: 'oklch(0.4 0.012 260)',
                txt: 'oklch(0.26 0.012 260)',
                'page-bg': 'oklch(0.985 0.002 260)',
                'card-border': 'oklch(0.9 0.006 260)',
                'input-border': 'oklch(0.86 0.008 260)',
                danger: 'oklch(0.5 0.16 25)',
                placeholder: 'oklch(0.68 0.01 260)',
                tone: {
                    amber: {
                        fg: 'oklch(0.42 0.09 70)',
                        bg: 'oklch(0.965 0.035 85)',
                        bd: 'oklch(0.86 0.07 80)',
                        'solid-fg': '#fff',
                        'solid-bg': 'oklch(0.6 0.11 70)',
                        'solid-bd': 'oklch(0.53 0.11 70)',
                    },
                    green: {
                        fg: 'oklch(0.4 0.09 155)',
                        bg: 'oklch(0.96 0.03 155)',
                        bd: 'oklch(0.86 0.06 155)',
                        'solid-fg': '#fff',
                        'solid-bg': 'oklch(0.48 0.11 155)',
                        'solid-bd': 'oklch(0.42 0.11 155)',
                    },
                    red: {
                        fg: 'oklch(0.44 0.13 25)',
                        bg: 'oklch(0.965 0.022 25)',
                        bd: 'oklch(0.87 0.05 25)',
                        'solid-fg': '#fff',
                        'solid-bg': 'oklch(0.52 0.16 25)',
                        'solid-bd': 'oklch(0.46 0.16 25)',
                    },
                    neutral: {
                        fg: 'oklch(0.42 0.012 260)',
                        bg: 'oklch(0.96 0.005 260)',
                        bd: 'oklch(0.9 0.006 260)',
                        'solid-fg': '#fff',
                        'solid-bg': 'oklch(0.42 0.012 260)',
                        'solid-bd': 'oklch(0.36 0.012 260)',
                    },
                },
            },
        },
    },
    plugins: [require('@tailwindcss/forms')],
};
