import { useState } from 'react';
import { Navigate, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { BedDouble, BedSingle } from 'lucide-react';
import { BookingSteps, StaySummary } from '../../components/booking.jsx';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { useBooking } from '../../context/BookingContext.jsx';
import { LIMITS } from '../../utils/validation/schemas.js';

/** Capacidad del tipo de habitación más grande (Familiar Palmeras). */
const LARGEST_ROOM = 4;

/**
 * Paso 2: ¿la reserva será de 1 habitación o de varias?
 * Cada habitación necesita al menos 1 huésped, así que con 3 huéspedes se
 * pueden reservar como mucho 3 habitaciones.
 */
export default function RoomsStep() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const booking = useBooking();
  const guests = Number(booking.stay.guests);
  const maxRooms = Math.min(LIMITS.maxRooms, guests);
  const minRooms = Math.ceil(guests / LARGEST_ROOM); // con 9 huéspedes, al menos 3 habitaciones

  const [mode, setMode] = useState(() => (booking.roomsCount > 1 || minRooms > 1 ? 'many' : 'one'));
  const [count, setCount] = useState(() => Math.min(maxRooms, Math.max(booking.roomsCount ?? 2, minRooms, 2)));
  useDocumentTitle(t('booking.steps.rooms'));

  if (!booking.stay.check_in) return <Navigate to="/reservar" replace />;

  const canBeOne = minRooms <= 1;
  const options = Array.from({ length: Math.max(0, maxRooms - 1) }, (_, i) => i + 2).filter((n) => n >= minRooms);

  function handleContinue(e) {
    e.preventDefault();
    booking.setRoomsCount(mode === 'one' ? 1 : count);
    navigate('/reservar/eleccion');
  }

  return (
    <section className="section">
      <div className="container narrow">
        <BookingSteps current="rooms" />
        <StaySummary stay={booking.stay} />
        <h1>{t('booking.rooms.title')}</h1>

        <form onSubmit={handleContinue} className="stack">
          <fieldset className="choice-group">
            <legend className="sr-only">{t('booking.rooms.title')}</legend>
            <label className={`choice ${mode === 'one' ? 'choice--active' : ''} ${!canBeOne ? 'choice--disabled' : ''}`}>
              <input type="radio" name="mode" value="one" checked={mode === 'one'} disabled={!canBeOne} onChange={() => setMode('one')} />
              <BedDouble aria-hidden="true" />
              <span>
                <strong>{t('booking.rooms.one')}</strong>
                <span className="muted small">{t('booking.rooms.oneHint')}</span>
              </span>
            </label>
            <label className={`choice ${mode === 'many' ? 'choice--active' : ''} ${options.length === 0 ? 'choice--disabled' : ''}`}>
              <input type="radio" name="mode" value="many" checked={mode === 'many'} disabled={options.length === 0} onChange={() => setMode('many')} />
              <span className="choice__icons" aria-hidden="true"><BedSingle /><BedSingle /></span>
              <span>
                <strong>{t('booking.rooms.many')}</strong>
                <span className="muted small">{t('booking.rooms.manyHint')}</span>
              </span>
            </label>
          </fieldset>

          {!canBeOne && <Alert type="info">{t('booking.rooms.needMany', { count: minRooms })}</Alert>}
          {guests === 1 && <Alert type="info">{t('booking.rooms.oneGuest')}</Alert>}

          {mode === 'many' && options.length > 0 && (
            <Field label={t('booking.rooms.howMany')} hint={t('booking.rooms.howManyHint', { max: LIMITS.maxRooms })}>
              {(p) => (
                <select {...p} className="select" value={count} onChange={(e) => setCount(Number(e.target.value))}>
                  {options.map((n) => (
                    <option key={n} value={n}>{t('common.roomsCount', { count: n })}</option>
                  ))}
                </select>
              )}
            </Field>
          )}

          <div className="actions">
            <button type="submit" className="btn btn--primary">{t('common.continue')}</button>
          </div>
        </form>
      </div>
    </section>
  );
}
