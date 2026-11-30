/**
 * Formato de fechas e importes según el idioma elegido.
 *
 * Las fechas de estancia viajan siempre como texto «AAAA-MM-DD» (sin hora):
 * así no hay sorpresas con zonas horarias. «Hoy» se calcula en la hora de
 * Madrid, igual que en el servidor.
 */

export const HOTEL_TIMEZONE = 'Europe/Madrid';

/** Idioma de la web → configuración regional para Intl. */
const REGION = { es: 'es-ES', en: 'en-GB', de: 'de-DE' };
const region = (lang) => REGION[lang] ?? REGION.es;

/** «Hoy» en Madrid, como AAAA-MM-DD. */
export function todayInHotel() {
  // en-CA formatea las fechas como AAAA-MM-DD.
  return new Intl.DateTimeFormat('en-CA', { timeZone: HOTEL_TIMEZONE }).format(new Date());
}

/** Suma días a una fecha AAAA-MM-DD (en UTC para que no influya el horario de verano). */
export function addDays(isoDate, days) {
  const d = new Date(`${isoDate}T00:00:00Z`);
  d.setUTCDate(d.getUTCDate() + days);
  return d.toISOString().slice(0, 10);
}

/** Noches entre dos fechas AAAA-MM-DD. */
export function nightsBetween(checkIn, checkOut) {
  if (!checkIn || !checkOut) return 0;
  const ms = new Date(`${checkOut}T00:00:00Z`) - new Date(`${checkIn}T00:00:00Z`);
  return Math.round(ms / 86_400_000);
}

/** 2027-07-01 → «jue, 1 jul 2027» (según idioma). */
export function formatDate(isoDate, lang, options = {}) {
  if (!isoDate) return '';
  return new Intl.DateTimeFormat(region(lang), {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
    ...options,
  }).format(new Date(`${isoDate.slice(0, 10)}T00:00:00Z`));
}

/** Fecha y hora de un instante ISO, en la hora del hotel. */
export function formatDateTime(isoDateTime, lang) {
  if (!isoDateTime) return '';
  return new Intl.DateTimeFormat(region(lang), {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: HOTEL_TIMEZONE,
  }).format(new Date(isoDateTime));
}

/** «123.45» → «123,45 €» (o «€123.45» en inglés). */
export function formatMoney(amount, lang) {
  return new Intl.NumberFormat(region(lang), {
    style: 'currency',
    currency: 'EUR',
    minimumFractionDigits: Number(amount) % 1 === 0 ? 0 : 2,
    maximumFractionDigits: 2,
  }).format(Number(amount ?? 0));
}
