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
                primary: '#3a0ca3',
                secondary: '#7209b7',
                soft: '#f4f2ff',
            },
        }
    },
};
