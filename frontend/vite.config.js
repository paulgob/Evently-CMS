import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// https://vite.dev/config/
// Dans Docker, API_URL vaut http://backend:8000
const apiTarget = process.env.API_URL ?? 'http://127.0.0.1:8000'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    proxy: {
      // En dev, les appels à /api sont redirigés vers le serveur Symfony (backend/)
      '/api': { target: apiTarget, changeOrigin: true },
      // Les images de la médiathèque sont servies par Symfony
      '/uploads': { target: apiTarget, changeOrigin: true },
    },
  },
})
