/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './index.html',
    './src/**/*.{vue,js,ts}',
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

    },
    
  },
  plugins: [],
  darkMode: false,
}

