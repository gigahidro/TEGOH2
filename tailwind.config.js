import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    future: {
        hoverOnlyWhenSupported: true,
    },
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Source Sans 3"', ...defaultTheme.fontFamily.sans],
                serif: ['Lora', ...defaultTheme.fontFamily.serif],
                heading: ['Lora', ...defaultTheme.fontFamily.serif],
                poppins: ['"Source Sans 3"', ...defaultTheme.fontFamily.sans],
                game: ['Nunito', ...defaultTheme.fontFamily.sans],
                gamedisplay: ['Fredoka', 'Nunito', ...defaultTheme.fontFamily.sans],
                gamemono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                tegoh: {
                    navy: '#355982',
                    'navy-hover': '#264263',
                    'navy-dark': '#1d324b',
                    canvas: '#F8FAFC',
                },
            },
        },
    },

    plugins: [forms],
};
