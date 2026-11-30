import api from './client.js';

/**
 * Llamadas a la API del panel de administración (/api/admin/*).
 * El panel está solo en español: todas las peticiones piden los mensajes en «es».
 */
const ES = { headers: { 'Accept-Language': 'es' } };
const data = (promise) => promise.then((r) => r.data);

const get = (url, params) => data(api.get(url, { ...ES, params }));
const post = (url, body) => data(api.post(url, body, ES));
const put = (url, body) => data(api.put(url, body, ES));
const patch = (url, body) => data(api.patch(url, body, ES));
const del = (url) => data(api.delete(url, ES));

export const adminApi = {
  dashboard: () => get('/admin/dashboard'),
  calendar: (params) => get('/admin/calendar', params),

  roomTypes: () => get('/admin/room-types'),
  roomType: (id) => get(`/admin/room-types/${id}`),
  createRoomType: (body) => post('/admin/room-types', body),
  updateRoomType: (id, body) => put(`/admin/room-types/${id}`, body),
  deleteRoomType: (id) => del(`/admin/room-types/${id}`),
  /** Sube una foto (multipart/form-data). */
  uploadImage: (typeId, file) => {
    const form = new FormData();
    form.append('image', file);
    return data(api.post(`/admin/room-types/${typeId}/images`, form, ES));
  },
  setCover: (imageId) => post(`/admin/room-type-images/${imageId}/cover`),
  deleteImage: (imageId) => del(`/admin/room-type-images/${imageId}`),

  rooms: (params) => get('/admin/rooms', params),
  createRoom: (body) => post('/admin/rooms', body),
  updateRoom: (id, body) => put(`/admin/rooms/${id}`, body),
  deleteRoom: (id) => del(`/admin/rooms/${id}`),

  amenities: () => get('/admin/amenities'),
  createAmenity: (body) => post('/admin/amenities', body),
  updateAmenity: (id, body) => put(`/admin/amenities/${id}`, body),
  deleteAmenity: (id) => del(`/admin/amenities/${id}`),

  seasons: (params) => get('/admin/seasons', params),
  createSeason: (body) => post('/admin/seasons', body),
  updateSeason: (id, body) => put(`/admin/seasons/${id}`, body),
  deleteSeason: (id) => del(`/admin/seasons/${id}`),

  blocks: (params) => get('/admin/date-blocks', params),
  /** Puede responder 409 con { affected: [...] } si hay reservas en esas fechas. */
  createBlock: (body) => post('/admin/date-blocks', body),
  deleteBlock: (id) => del(`/admin/date-blocks/${id}`),

  reservations: (params) => get('/admin/reservations', params),
  reservation: (code) => get(`/admin/reservations/${encodeURIComponent(code)}`),
  changeStatus: (code, body) => patch(`/admin/reservations/${encodeURIComponent(code)}/status`, body),

  emails: (params) => get('/admin/emails', params),
  email: (id) => get(`/admin/emails/${id}`),
};
