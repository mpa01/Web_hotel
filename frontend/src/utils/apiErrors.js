/**
 * Convierte los errores de la API en mensajes para el usuario.
 *
 * Laravel responde a una validación fallida con 422 y
 * { message, errors: { campo: ["mensaje ya traducido"] } }.
 * Los mensajes vienen en el idioma de la web porque se envía Accept-Language.
 */

/** Lista de mensajes de error de una respuesta (o uno genérico). */
export function errorMessages(error, t) {
  const data = error?.response?.data;

  if (data?.errors) {
    return Object.values(data.errors).flat();
  }
  if (!error?.response) {
    return [t('errors.network')];
  }

  const status = error.response.status;
  if (status === 419) return [t('errors.sessionExpired')];
  if (status === 429) return [t('errors.tooManyAttempts')];
  if (status === 404) return [t('errors.notFound')];
  if (status >= 500) return [t('errors.server')];

  return [data?.message || t('errors.generic')];
}

/**
 * Pasa los errores 422 a los campos del formulario de react-hook-form.
 * Devuelve los mensajes que no corresponden a ningún campo del formulario.
 */
export function applyServerErrors(error, setError, fields, t) {
  const errors = error?.response?.data?.errors;
  if (!errors) return errorMessages(error, t);

  const rest = [];
  for (const [field, messages] of Object.entries(errors)) {
    if (fields.includes(field)) {
      setError(field, { type: 'server', message: messages[0] });
    } else {
      rest.push(...messages);
    }
  }
  return rest;
}
