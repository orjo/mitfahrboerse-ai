/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './index.html',
    './src/**/*.{vue,js,ts}',
    './vueform.config.js',
    './node_modules/@vueform/vueform/themes/tailwind/**/*.{vue,js}',
  ],
  purge: [
    './index.html',
    './src/**/*.{vue,js,ts}',
    './vueform.config.js',
    './node_modules/@vueform/vueform/themes/tailwind/**/*.{vue,js}',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Overpass"', 'sans-serif'],
      },

      colors: {
        redfont: {
          50: "#FFAEAC",
          100: "#D97674",
          200: "#C06967",
        },
        beige: {
          300: '#633635',
          600: '#313D3D',
        },
        old24_beige: {
          300: '#D9C592',
          600: '#A68C4F',
        },
        turq: {
          300: '#53706B',
          600: '#313D3D',
          900: '#214551',
        },
      },

      form: (theme) => ({
        primary: theme('colors.turq.600'),
        danger: theme('colors.redfont.50'),
        success:  theme('colors.gray.300'),
        bgColors: {
          btnSecondary: theme('colors.turq.300'),
          success: theme('colors.turq.600'),
        },
        textColors: {
          btnSecondary: '#fff',
        },
        borderColors: {
          hr: theme('colors.beige.600'),
        }
      }),
    },
    
  },
  plugins: [
    require('@vueform/vueform/tailwind'),
  ],
  darkMode: false,
  vfDarkMode: false,
}

