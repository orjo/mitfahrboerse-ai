import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// Port des lokalen PHP-Servers (siehe "dev:api" in der package.json im Hauptordner)
const API_PORT = process.env.MFB_API_PORT || 8000

// https://vitejs.dev/config/
export default defineConfig({
  plugins: [vue()],

  base: '/mitfahrboerse',

  server: {
    proxy: {
      // Das Frontend ruft /mitfahrboerse/api/ auf; lokal leitet Vite das an PHP weiter
      '/mitfahrboerse/api': {
        target: `http://localhost:${API_PORT}`,
        rewrite: (path) => path.replace(/^\/mitfahrboerse\/api/, ''),
      },
    },
  },

  // Unit-Tests (npm test): liegen in frontend/tests/, werden nicht ins Bundle gebaut
  test: {
    environment: 'jsdom',
    include: ['tests/**/*.test.js'],
  },
})
