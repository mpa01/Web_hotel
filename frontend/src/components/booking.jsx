import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { CalendarDays, Check, Users } from 'lucide-react';
import { formatDate, formatMoney, nightsBetween } from '../utils/format.js';

/**
 * Componentes del flujo de reserva.
 */

const STEPS = ['stay', 'rooms', 'choose', 'summary', 'payment'];

/** Barra de pasos: 1 Fechas · 2 Habitaciones · 3 Elección · 4 Resumen · 5 Pago. */
export function BookingSteps({ current }) {
  const { t } = useTranslation();
  const currentIndex = STEPS.indexOf(current);

  return (
    <nav className="steps" aria-label={t('booking.stepsLabel')}>
      <ol>
        {STEPS.map((step, i) => {
          const state = i < currentIndex ? 'done' : i === currentIndex ? 'current' : 'todo';
          return (
            <li key={step} className={`steps__item steps__item--${state}`} aria-current={state === 'current' ? 'step' : undefined}>
              <span className="steps__dot" aria-hidden="true">{state === 'done' ? <Check size={14} /> : i + 1}</span>
              <span className="steps__label">{t(`booking.steps.${step}`)}</span>
            </li>
          );
        })}
      </ol>
    </nav>
  );
}

/** Resumen de la búsqueda (fechas y huéspedes) con enlace para cambiarla. */
export function StaySummary({ stay, roomsCount, editTo = '/reservar' }) {
  const { t, i18n } = useTranslation();
  const nights = nightsBetween(stay.check_in, stay.check_out);

  return (
    <div className="stay-summary">
      <span>
        <CalendarDays size={18} aria-hidden="true" />
        {formatDate(stay.check_in, i18n.language)} → {formatDate(stay.check_out, i18n.language)}
        <span className="muted"> · {t('common.nightsCount', { count: nights })}</span>
      </span>
      <span>
        <Users size={18} aria-hidden="true" />
        {t('common.guestsCount', { count: stay.guests })}
        {roomsCount ? ` · ${t('common.roomsCount', { count: roomsCount })}` : ''}
      </span>
      <Link to={editTo} className="btn btn--ghost btn--small">{t('common.change')}</Link>
    </div>
  );
}

/** Desglose del precio noche a noche (desplegable). */
export function NightlyBreakdown({ nightly }) {
  const { t, i18n } = useTranslation();
  if (!nightly?.length) return null;

  return (
    <details className="nightly">
      <summary>{t('booking.nightlyDetail')}</summary>
      <ul>
        {nightly.map((n) => (
          <li key={n.date}>
            <span>
              {formatDate(n.date, i18n.language)}
              {n.season && <span className="muted small"> · {n.season}</span>}
            </span>
            <span>{formatMoney(n.price, i18n.language)}</span>
          </li>
        ))}
      </ul>
    </details>
  );
}

/** Cuenta atrás hasta `until` (ISO). Llama a onExpire al llegar a cero. */
export function Countdown({ until, onExpire }) {
  const { t } = useTranslation();
  const [left, setLeft] = useState(() => Math.max(0, new Date(until) - Date.now()));

  useEffect(() => {
    const timer = setInterval(() => {
      const ms = Math.max(0, new Date(until) - Date.now());
      setLeft(ms);
      if (ms === 0) {
        clearInterval(timer);
        onExpire?.();
      }
    }, 1000);
    return () => clearInterval(timer);
  }, [until, onExpire]);

  const minutes = String(Math.floor(left / 60000)).padStart(2, '0');
  const seconds = String(Math.floor((left % 60000) / 1000)).padStart(2, '0');

  return (
    <p className="countdown" role="timer" aria-live="off">
      <span className="countdown__value">{minutes}:{seconds}</span>
      <span className="muted small">{t('payment.holdLeft')}</span>
    </p>
  );
}
