import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// base: '/' because pages have real addresses (/property/…), so assets must load from
// the domain root on every page (F15). `npm run build:release` copies the build into
// the Laravel app (scripts/build-release.mjs).
export default defineConfig({
  plugins: [react()],
  // Development only: forward API calls and uploaded photos to the local Laravel server
  // (cd backend && php artisan serve), so the React dev server shows database listings (F17)
  server: {
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      '/uploads': 'http://127.0.0.1:8000',
    },
  },
  base: '/',
  build: {
    outDir: 'dist',
    sourcemap: false,
    assetsInlineLimit: 4096,
    chunkSizeWarningLimit: 800,
  },
})
