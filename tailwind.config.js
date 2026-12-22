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
                navy: {
                    DEFAULT: '#232B60',
                    dark: '#1A2050',
                },
                lavender: '#E4E9FA',
                brand: {
                    DEFAULT: '#DD6B12',
                    light: '#F08A2C',
                },
            },
        },
    },

    plugins: [forms],
};