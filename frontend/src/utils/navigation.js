/**
 * Solo acepta rutas internas en ?volver= (p. ej. «/reservar/resumen»).
 * Evita que un enlace manipulado lleve al usuario a otra web después del login.
 */
export function safeReturnPath(value, fallback = '/mis-reservas') {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.startsWith('/\\')
    ? value
    : fallback;
}
