import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

/**
 * Configuración de Vite.
 *
 * El proxy hace que la web y la API compartan origen (http://localhost:5173):
 * el navegador cree que todo viene del mismo sitio, así las cookies de sesión
 * de Laravel Sanctum funcionan sin configurar CORS.
 */
const BACKEND = 'http://127.0.0.1:8000';

export default defineConfig({
  plugins: [react()],
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true, // si el puerto está ocupado, avisa en vez de usar otro (rompería las cookies)
    proxy: {
      '/api': BACKEND,
      '/sanctum': BACKEND,
      '/storage': BACKEND, // fotos que suba el administrador
    },
  },
});
