/** @type {import('tailwindcss').Config} */
// Replaces the inline `tailwind.config = {...}` blocks that used to ship with the Tailwind CDN script.
export default {
    content: [
    './resources/views/**/*.blade.php',
    './app/**/*.php',
    './resources/js/**/*.js',
    './public/js/**/*.js',
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
],
    theme: {
        extend: {
            colors: {
                gold: '#d4af37',
                'royal-blue': '#00308F',
                navy: '#0a2463',
                cream: '#f5f2e9',
                'light-blue': '#e8f0f7',
                sage: '#87a96b',
                taupe: '#b8a99a',
            },
            fontFamily: {
                cormorant: ['Cormorant Garamond', 'serif'],
                montserrat: ['Montserrat', 'sans-serif'],
            },
        }
    },
};
