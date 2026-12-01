import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  // Caminhos relativos: funciona em https://<usuario>.github.io/<repositorio>/ sem configurar o nome do repositório
  base: './',
  // O build vai para docs/, que o GitHub Pages publica direto da branch main (pasta /docs)
  build: { outDir: 'docs' },
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
})
