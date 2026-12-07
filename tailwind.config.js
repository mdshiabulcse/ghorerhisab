// GhorerHisab — Tailwind CSS v3 config (Laravel Breeze + Vue uses v3).
// Using Tailwind v4 instead? See tailwind-v4-theme.css in this folder.
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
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
        sans: ['"Hind Siliguri"', ...defaultTheme.fontFamily.sans],
      },
      colors: {
        brand: { DEFAULT: '#0B6E4F', dark: '#084C38', soft: '#0E8460', tint: '#EAF4EF' },
        gold: { DEFAULT: '#F2B544', ink: '#6B4A10', tint: '#FFF6E5', border: '#F4D9A6', soft: '#FDF0D8' },
        in: { DEFAULT: '#0B7A4B', tint: '#E3F3EB', deep: '#0A5A3A' },
        out: { DEFAULT: '#C2412D', ink: '#A8361F', tint: '#FBE9E5', deep: '#7A2A1C' },
        ink: { DEFAULT: '#14201B', 2: '#3F4D47', muted: '#5B6B64', ongreen: '#CFE8DD', notice: '#2C3A34', light: '#E4F2EC', oncard: '#B8C4BE' },
        surface: { bg: '#F6F7F5', card: '#FFFFFF', border: '#E1E6E3', input: '#CDD5D1', divider: '#EEF1EF', segment: '#E8ECEA', unread: '#F1F8F4', dash: '#AEB9B4' },
        // Avatar and notification tiles, as used in the screen HTML.
        info: { tint: '#E7EEFB', ink: '#24467A' },
        plum: { tint: '#F1E8F8' },
      },
      borderRadius: { field: '14px', card: '18px', header: '28px' },
      maxWidth: { phone: '390px' },
      height: { touch: '44px', btn: '54px', nav: '76px' },
      minHeight: { touch: '44px' },
      boxShadow: { fab: '0 6px 16px rgba(11,110,79,0.35)' },
    },
  },
  plugins: [forms],
};
