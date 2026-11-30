import { useCallback, useEffect, useState } from 'react';
import { AlertCircle, CheckCircle2 } from 'lucide-react';
import { formatDate, formatDateTime, formatMoney } from '../../utils/format.js';

/**
 * Utilidades comunes del panel de administración (solo en español).
 */

export const STATUS_LABELS = {
  pending_payment: 'Pendiente de pago',
  confirmed: 'Confirmada',
  cancelled: 'Cancelada',
  checked_in: 'En curso',
  completed: 'Completada',
  no_show: 'No presentado',
};

/** Texto del botón para pasar a cada estado. */
export const TRANSITION_LABELS = {
  confirmed: 'Confirmar',
  checked_in: 'Hacer check-in',
  completed: 'Hacer check-out',
  no_show: 'Marcar «no presentado»',
  cancelled: 'Cancelar reserva',
};

export function StatusTag({ status, expired }) {
  if (expired) return <span className="badge badge--cancelled">Caducada</span>;
  return <span className={`badge badge--${status}`}>{STATUS_LABELS[status] ?? status}</span>;
}

export const money = (amount) => formatMoney(amount, 'es');
export const date = (iso, opts) => formatDate(iso, 'es', opts);
export const dateTime = (iso) => formatDateTime(iso, 'es');
/** 2027-07-01 → «01/07/2027» */
export const shortDate = (iso) => (iso ? iso.slice(0, 10).split('-').reverse().join('/') : '');

/** Mensajes de error de una respuesta de la API, en español. */
export function adminErrors(error) {
  const data = error?.response?.data;
  if (data?.errors) return Object.values(data.errors).flat();
  if (!error?.response) return ['No se puede conectar con el servidor. ¿Está arrancado (npm run dev)?'];
  const status = error.response.status;
  if (status === 403) return ['Solo los administradores pueden hacer esto.'];
  if (status === 404) return ['No se ha encontrado.'];
  if (status >= 500) return ['Error del servidor. Mira la terminal de npm run dev.'];
  return [data?.message || 'Algo ha ido mal.'];
}

/** Errores 422 agrupados por campo: { campo: "mensaje" }. */
export function fieldErrors(error) {
  const errors = error?.response?.data?.errors ?? {};
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0]]));
}

/**
 * Carga datos de la API y permite recargarlos.
 * const { data, error, loading, reload } = useLoad(() => adminApi.rooms(), []);
 */
export function useLoad(loader, deps) {
  const [state, setState] = useState({ data: null, error: null, loading: true });
  // eslint-disable-next-line react-hooks/exhaustive-deps
  const load = useCallback(loader, deps);

  const reload = useCallback(() => {
    setState((s) => ({ ...s, loading: true, error: null }));
    return load()
      .then((data) => setState({ data, error: null, loading: false }))
      .catch((e) => setState({ data: null, error: adminErrors(e), loading: false }));
  }, [load]);

  useEffect(() => {
    reload();
  }, [reload]);

  return { ...state, reload, setData: (data) => setState((s) => ({ ...s, data })) };
}

/** Aviso de error o de éxito del panel. */
export function Notice({ errors, success }) {
  if (success) {
    return (
      <div className="alert alert--success" role="status">
        <CheckCircle2 size={18} aria-hidden="true" />
        <span>{success}</span>
      </div>
    );
  }
  if (!errors?.length) return null;
  return (
    <div className="alert alert--error" role="alert">
      <AlertCircle size={18} aria-hidden="true" />
      {errors.length === 1 ? <span>{errors[0]}</span> : <ul>{errors.map((e, i) => <li key={i}>{e}</li>)}</ul>}
    </div>
  );
}

/** Mensaje de error pequeño bajo un campo. */
export function FieldError({ id, message }) {
  if (!message) return null;
  return <span id={id} className="field__error" role="alert">{message}</span>;
}

/** Cabecera de cada página del panel. */
export function AdminHeader({ title, children }) {
  return (
    <header className="admin-head">
      <h1>{title}</h1>
      {children && <div className="admin-head__actions">{children}</div>}
    </header>
  );
}

export const LOCALE_NAMES = { es: 'Español', en: 'Inglés', de: 'Alemán' };
export const LOCALES = ['es', 'en', 'de'];
