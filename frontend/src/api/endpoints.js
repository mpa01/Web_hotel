import api, { ensureCsrf } from './client.js';

/**
 * Todas las llamadas a la API en un solo sitio.
 * Cada función devuelve directamente los datos de la respuesta.
 */

const data = (promise) => promise.then((r) => r.data);

/* ---------- Cuenta ---------- */

export const authApi = {
  me: () => data(api.get('/me')),
  login: async (credentials) => {
    await ensureCsrf();
    return data(api.post('/login', credentials));
  },
  register: async (fields) => {
    await ensureCsrf();
    return data(api.post('/register', fields));
  },
  logout: () => api.post('/logout'),
  updateProfile: (fields) => data(api.patch('/me', fields)),
  forgotPassword: async (email) => {
    await ensureCsrf();
    return data(api.post('/forgot-password', { email }));
  },
  resetPassword: async (fields) => {
    await ensureCsrf();
    return data(api.post('/reset-password', fields));
  },
};

/* ---------- Catálogo y disponibilidad ---------- */

export const catalogApi = {
  roomTypes: () => data(api.get('/room-types')),
  roomType: (slug) => data(api.get(`/room-types/${encodeURIComponent(slug)}`)),
  /** { check_in, check_out, guests, rooms } */
  availability: (params) => data(api.get('/availability', { params })),
  /** Habitaciones concretas libres de un tipo. */
  freeRooms: (slug, params) => data(api.get(`/availability/${encodeURIComponent(slug)}/rooms`, { params })),
};

/* ---------- Reservas ---------- */

export const reservationsApi = {
  list: () => data(api.get('/reservations')),
  get: (code) => data(api.get(`/reservations/${encodeURIComponent(code)}`)),
  /** { check_in, check_out, rooms: [{ room_id, guests }], special_requests } */
  create: (payload) => data(api.post('/reservations', payload)),
  cancellationQuote: (code) => data(api.get(`/reservations/${encodeURIComponent(code)}/cancellation-quote`)),
  cancel: (code) => data(api.post(`/reservations/${encodeURIComponent(code)}/cancel`)),
  /** Pago simulado: { holder, number, exp_month, exp_year, cvc } */
  pay: (code, card) => data(api.post(`/reservations/${encodeURIComponent(code)}/pay`, card)),
};
