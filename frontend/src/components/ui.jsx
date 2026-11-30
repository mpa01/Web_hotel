import { useEffect, useId } from 'react';
import { useTranslation } from 'react-i18next';
import { AlertCircle, CheckCircle2, Info, TriangleAlert } from 'lucide-react';

/**
 * Piezas pequeñas de interfaz reutilizadas en toda la web.
 */

/** Campo de formulario accesible: label enlazado, pista y error (traducido) anunciado al lector de pantalla. */
export function Field({ label, error, hint, children, id: givenId }) {
  const { t } = useTranslation();
  const autoId = useId();
  const id = givenId ?? autoId;
  const hintId = hint ? `${id}-hint` : undefined;
  const errorId = error ? `${id}-error` : undefined;

  // El hijo es una función que recibe las props que debe poner en su <input>.
  const inputProps = {
    id,
    'aria-invalid': error ? 'true' : 'false',
    'aria-describedby': [hintId, errorId].filter(Boolean).join(' ') || undefined,
  };

  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      {children(inputProps)}
      {hint && <span id={hintId} className="field__hint">{hint}</span>}
      {error && (
        <span id={errorId} className="field__error" role="alert">
          {/* Los errores de zod son claves de traducción; los del servidor ya vienen traducidos. */}
          {t(error, { defaultValue: error })}
        </span>
      )}
    </div>
  );
}

const ALERT_ICONS = { error: AlertCircle, success: CheckCircle2, info: Info, warning: TriangleAlert };

/** Aviso de color con icono. `messages` puede ser una lista (errores de la API). */
export function Alert({ type = 'info', title, messages, children }) {
  const Icon = ALERT_ICONS[type];
  const list = (messages ?? []).filter(Boolean);
  if (!title && !children && list.length === 0) return null;

  return (
    <div className={`alert alert--${type}`} role={type === 'error' ? 'alert' : 'status'}>
      <Icon size={18} aria-hidden="true" />
      <div>
        {title && <strong>{title}</strong>}
        {list.length === 1 && !title && <span>{list[0]}</span>}
        {(list.length > 1 || (title && list.length > 0)) && (
          <ul>
            {list.map((m, i) => (
              <li key={i}>{m}</li>
            ))}
          </ul>
        )}
        {children}
      </div>
    </div>
  );
}

export function Loading({ label }) {
  const { t } = useTranslation();
  return (
    <div className="loading" role="status">
      <div className="spinner" aria-hidden="true" />
      <span>{label ?? t('common.loading')}</span>
    </div>
  );
}

/** Etiqueta de estado de una reserva. Una pendiente cuya retención ha pasado se muestra como «caducada». */
export function StatusBadge({ status, expired }) {
  const { t } = useTranslation();
  if (expired) return <span className="badge badge--cancelled">{t('status.expired')}</span>;
  return <span className={`badge badge--${status}`}>{t(`status.${status}`)}</span>;
}

/** Cambia el título de la pestaña del navegador. */
export function useDocumentTitle(title) {
  useEffect(() => {
    document.title = title ? `${title} · AI Hotels` : 'AI Hotels';
  }, [title]);
}
