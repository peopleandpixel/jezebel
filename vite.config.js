import { defineConfig } from 'vite';
import path from 'path';

export default defineConfig({
  root: path.resolve(__dirname, 'frontend'),
  base: '/dist/',
  build: {
    outDir: path.resolve(__dirname, 'public/dist'),
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: path.resolve(__dirname, 'frontend/main.js'),
    },
  },
  server: {
    strictPort: true,
    port: 5173,
    host: true,
  },
});
