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
        // Kontraste (WCAG AA, Ziel 4,5:1) auf dem roten Kasten beige-300 / auf turq-600:
        //   50  Fehlertexte          #FFCFCD  7,2:1 / 8,1:1  (vorher #FFAEAC)
        //   100 Überschriften/Labels #F0A09E  4,9:1 / 5,5:1  (vorher #D97674, nur 3,2:1)
        // 50 und 100 bleiben bewusst unterschiedlich hell, damit Fehler von Überschriften unterscheidbar sind.
        redfont: {
          50: "#FFCFCD",
          100: "#F0A09E",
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

