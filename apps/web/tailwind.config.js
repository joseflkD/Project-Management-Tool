/** @type {import('tailwindcss').Config} */

// Colours come from the CSS variables in app/assets/css/main.css,
// so every class works in both light and dark mode.
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`

export default {
  darkMode: 'class',
  content: [
    './app/**/*.{vue,js,ts}',
  ],
  // Project colours come from the API as a name (utils/lanes.ts)
  safelist: ['lane-amber', 'lane-blue', 'lane-coral', 'lane-green', 'lane-violet', 'lane-teal', 'lane-pink', 'lane-sand'],
  theme: {
    extend: {
      // Stronger than the built-in curves: quick to respond, gentle to settle.
      // ease-out-strong for things appearing and leaving, ease-in-out-strong
      // for things moving on screen.
      transitionTimingFunction: {
        'out-strong': 'cubic-bezier(0.23, 1, 0.32, 1)',
        'in-out-strong': 'cubic-bezier(0.77, 0, 0.175, 1)',
      },
      colors: {
        page: token('page'),
        bg: token('bg'),
        surface: token('surface'),
        'surface-2': token('surface-2'),
        border: token('border'),
        fg: token('fg'),
        muted: token('muted'),
        accent: {
          DEFAULT: token('accent'),
          hover: token('accent-hover'),
          fg: token('accent-fg'),
        },
        brand: token('brand'),
        lane: { soft: token('lane-soft'), strong: token('lane-strong') },
        soft: token('soft'),
        sun: { DEFAULT: token('sun'), hover: token('sun-hover') },
        'on-sun': token('on-sun'),
        side: token('side'),
        track: token('track'),
        success: token('success'),
        warning: token('warning'),
        danger: token('danger'),
      },
      fontFamily: {
        sans: ['Figtree', '"Segoe UI"', 'sans-serif'],
        display: ['Figtree', '"Segoe UI"', 'sans-serif'],
        // Task codes use the same face; font-mono just marks them as codes
        mono: ['Figtree', '"Segoe UI"', 'sans-serif'],
      },
      // A step larger than Tailwind's, so nothing is set below 13px
      fontSize: {
        xs: ['0.8125rem', '1.125rem'],
        sm: ['0.9375rem', '1.375rem'],
      },
      borderRadius: {
        DEFAULT: '0.25rem',
        lg: '0.5rem',
        xl: '0.75rem',
        '2xl': '1rem',
        full: '9999px',
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
  ],
}
