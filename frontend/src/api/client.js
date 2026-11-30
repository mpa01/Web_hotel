import axios from 'axios';
import i18n from '../i18n/index.js';

/**
 * Cliente HTTP de la API de Laravel.
 *
 * - baseURL «/api»: Vite reenvía /api al backend (ver vite.config.js), así la
 *   web y la API comparten origen y la cookie de sesión funciona.
 * - withCredentials + XSRF: Sanctum en modo SPA. Axios lee la cookie
 *   XSRF-TOKEN y la envía en la cabecera X-XSRF-TOKEN en cada POST/PATCH.
 * - Accept-Language: la API responde (y valida) en el idioma de la web.
 */
const api = axios.create({
  baseURL: '/api',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
  // El panel de administración fija «es»; el resto usa el idioma de la web.
  if (!config.headers['Accept-Language']) {
    config.headers['Accept-Language'] = i18n.language || 'es';
  }
  return config;
});

/** Pide la cookie CSRF. Hay que llamarla antes de login, registro, etc. */
export async function ensureCsrf() {
  await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
}

/**
 * Para peticiones que cambian datos: si la sesión CSRF ha caducado (419),
 * pide una cookie nueva y repite la petición una vez.
 */
api.interceptors.response.use(undefined, async (error) => {
  const original = error.config;
  if (error.response?.status === 419 && original && !original._retried) {
    original._retried = true;
    await ensureCsrf();
    return api(original);
  }
  return Promise.reject(error);
});

export default api;
