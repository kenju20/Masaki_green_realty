import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// base: '/' because pages have real addresses (/property/…), so assets must load from
// the domain root on every page (F15). `npm run build:release` copies the build into
// the Laravel app (scripts/build-release.mjs).
export default defineConfig({
  plugins: [react()],
  base: '/',
  build: {
    outDir: 'dist',
    sourcemap: false,
    assetsInlineLimit: 4096,
    chunkSizeWarningLimit: 800,
  },
})
