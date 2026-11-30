import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { Check, DoorOpen, Pencil } from 'lucide-react';
import RoomTypeCard from '../../components/RoomTypeCard.jsx';
import { BookingSteps, NightlyBreakdown, StaySummary } from '../../components/booking.jsx';
import { Alert, Field, Loading, useDocumentTitle } from '../../components/ui.jsx';
import { useBooking } from '../../context/BookingContext.jsx';
import { catalogApi } from '../../api/endpoints.js';
import { errorMessages } from '../../utils/apiErrors.js';
import { formatMoney } from '../../utils/format.js';

/**
 * Paso 3: para cada habitación de la reserva, el cliente elige primero un
 * TIPO y después una HABITACIÓN CONCRETA de ese tipo (y, si reserva varias,
 * cuántos huéspedes van en ella).
 */
export default function ChooseStep() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const booking = useBooking();
  const { stay, roomsCount, selections } = booking;

  const [result, setResult] = useState(null);
  const [error, setError] = useState(null);
  // Índice de la habitación que se está eligiendo ahora (la primera sin elegir).
  const firstEmpty = selections.findIndex((s) => !s);
  const [editing, setEditing] = useState(firstEmpty === -1 ? null : firstEmpty);
  useDocumentTitle(t('booking.steps.choose'));

  const ready = Boolean(stay.check_in && roomsCount);

  useEffect(() => {
    if (!ready) return;
    setResult(null);
    setError(null);
    catalogApi
      .availability({ check_in: stay.check_in, check_out: stay.check_out, guests: stay.guests, rooms: roomsCount })
      .then(setResult)
      .catch((e) => setError(errorMessages(e, t)));
  }, [ready, stay.check_in, stay.check_out, stay.guests, roomsCount, i18n.language, t]);

  if (!stay.check_in) return <Navigate to="/reservar" replace />;
  if (!roomsCount) return <Navigate to="/reservar/habitaciones" replace />;

  const single = roomsCount === 1;
  const chosen = selections.filter(Boolean);
  const guestsAssigned = chosen.reduce((sum, s) => sum + s.guests, 0);
  const allChosen = chosen.length === roomsCount;
  const guestsOk = guestsAssigned === Number(stay.guests);
  const total = chosen.reduce((sum, s) => sum + Number(s.price_total), 0);

  /**
   * Máximo de huéspedes que pueden ir en la habitación `index`: el total, menos
   * los ya asignados a otras habitaciones, menos 1 por cada otra habitación
   * aún sin elegir (cada habitación necesita al menos un huésped).
   */
  function maxGuestsFor(index) {
    const others = selections.filter((s, i) => s && i !== index);
    const assignedToOthers = others.reduce((sum, s) => sum + s.guests, 0);
    const emptyOthers = roomsCount - 1 - others.length;
    return Number(stay.guests) - assignedToOthers - emptyOthers;
  }

  function save(index, selection) {
    booking.setSelection(index, selection);
    const next = selections.findIndex((s, i) => i !== index && !s);
    setEditing(next === -1 ? null : next);
  }

  return (
    <section className="section">
      <div className="container">
        <BookingSteps current="choose" />
        <StaySummary stay={stay} roomsCount={roomsCount} />
        <h1>{t(single ? 'booking.choose.titleOne' : 'booking.choose.titleMany')}</h1>

        {error && <Alert type="error" messages={error} />}
        {!result && !error && <Loading label={t('booking.choose.searching')} />}

        {result && result.room_types.length === 0 && (
          <Alert type="warning" title={t(result.hotel_closed ? 'booking.choose.closed' : 'booking.choose.noneTitle')}>
            <p>{t('booking.choose.noneText')}</p>
            <Link to="/reservar">{t('booking.choose.otherDates')}</Link>
          </Alert>
        )}
        {result && result.room_types.length > 0 && !result.enough_rooms && (
          <Alert type="warning">{t('booking.choose.notEnough', { count: roomsCount })}</Alert>
        )}

        {result && result.room_types.length > 0 && (
          <div className="stack">
            {selections.map((selection, index) => (
              <RoomSlot
                key={index}
                index={index}
                single={single}
                stay={stay}
                types={result.room_types}
                selection={selection}
                others={selections.filter((s, i) => s && i !== index)}
                guestsLeft={maxGuestsFor(index)}
                isEditing={editing === index}
                onEdit={() => setEditing(index)}
                onSave={(sel) => save(index, sel)}
              />
            ))}

            <div className="panel total-bar">
              <div>
                <p className="price">
                  <span className="price__label">{t('booking.total')}</span>
                  <span className="price__value">{formatMoney(total, i18n.language)}</span>
                </p>
                {!single && (
                  <p className={`small ${allChosen && !guestsOk ? 'field__error' : 'muted'}`}>
                    {t('booking.choose.guestsAssigned', { assigned: guestsAssigned, total: stay.guests })}
                  </p>
                )}
              </div>
              <button
                type="button"
                className="btn btn--primary"
                disabled={!allChosen || !guestsOk}
                onClick={() => navigate('/reservar/resumen')}
              >
                {t('common.continue')}
              </button>
            </div>
          </div>
        )}
      </div>
    </section>
  );
}

/** Una habitación de la reserva: ya elegida (resumen) o en elección (tipo → habitación → huéspedes). */
function RoomSlot({ index, single, stay, types, selection, others, guestsLeft, isEditing, onEdit, onSave }) {
  const { t, i18n } = useTranslation();
  const [slug, setSlug] = useState(selection?.slug ?? null);
  const [free, setFree] = useState(null);
  const [error, setError] = useState(null);
  const [roomId, setRoomId] = useState(selection?.room_id ?? null);
  const [guests, setGuests] = useState(selection?.guests ?? 1);

  const type = types.find((ty) => ty.slug === slug);
  const takenIds = useMemo(() => others.map((s) => s.room_id), [others]);

  // Habitaciones de este tipo que ya ha elegido el cliente para otras posiciones.
  const usedOfType = useCallback((typeSlug) => others.filter((s) => s.slug === typeSlug).length, [others]);

  // Al elegir un tipo, se piden sus habitaciones concretas libres.
  useEffect(() => {
    if (!isEditing || !slug) return;
    setFree(null);
    setError(null);
    catalogApi
      .freeRooms(slug, { check_in: stay.check_in, check_out: stay.check_out })
      .then((data) => setFree(data.rooms))
      .catch((e) => setError(errorMessages(e, t)));
  }, [isEditing, slug, stay.check_in, stay.check_out, t]);

  // Con 1 habitación van todos los huéspedes; con varias, el cliente lo indica (máx. la capacidad).
  const maxGuests = type ? Math.max(1, Math.min(type.capacity, guestsLeft)) : 1;
  const finalGuests = single ? Number(stay.guests) : Math.min(guests, maxGuests);

  function confirm() {
    const room = free.find((r) => r.id === roomId);
    onSave({
      slug: type.slug,
      typeName: type.name,
      capacity: type.capacity,
      room_id: room.id,
      number: room.number,
      floor: room.floor,
      guests: finalGuests,
      price_total: type.price_total,
      nightly: type.nightly,
    });
  }

  const title = single ? t('booking.choose.yourRoom') : t('booking.choose.roomN', { n: index + 1 });

  // Resumen de una habitación ya elegida.
  if (!isEditing) {
    return (
      <div className={`panel slot ${selection ? 'slot--done' : ''}`}>
        <div className="slot__head">
          <h2 className="h-small">
            {selection && <Check size={18} aria-hidden="true" className="slot__check" />} {title}
          </h2>
          {selection ? (
            <button type="button" className="btn btn--ghost btn--small" onClick={onEdit}>
              <Pencil size={16} aria-hidden="true" /> {t('common.change')}
            </button>
          ) : (
            <button type="button" className="btn btn--secondary btn--small" onClick={onEdit}>{t('booking.choose.choose')}</button>
          )}
        </div>
        {selection && (
          <p className="slot__summary">
            <strong>{selection.typeName}</strong> · {t('booking.choose.roomNumber', { number: selection.number, floor: selection.floor })} ·{' '}
            {t('common.guestsCount', { count: selection.guests })} · {formatMoney(selection.price_total, i18n.language)}
          </p>
        )}
      </div>
    );
  }

  return (
    <div className="panel slot slot--editing">
      <h2 className="h-small">{title}</h2>

      {/* a) Tipo de habitación */}
      <p className="slot__step">{t('booking.choose.pickType')}</p>
      <div className="grid grid--2 grid--3">
        {types.map((ty) => {
          const left = ty.available_rooms - usedOfType(ty.slug);
          const tooSmall = single && ty.capacity < Number(stay.guests);
          return (
            <RoomTypeCard key={ty.slug} type={ty} price={ty.price_total} priceLabel={t('booking.choose.stayPrice')}>
              <p className="small muted">{t('booking.choose.left', { count: left })}</p>
              <button
                type="button"
                className={`btn btn--small ${slug === ty.slug ? 'btn--primary' : 'btn--secondary'}`}
                aria-pressed={slug === ty.slug}
                disabled={left <= 0 || tooSmall}
                onClick={() => {
                  setSlug(ty.slug);
                  setRoomId(null);
                }}
              >
                {slug === ty.slug ? t('booking.choose.selected') : t('booking.choose.choose')}
              </button>
            </RoomTypeCard>
          );
        })}
      </div>

      {/* b) Habitación concreta */}
      {type && (
        <div className="slot__rooms">
          <p className="slot__step">{t('booking.choose.pickRoom', { type: type.name })}</p>
          <NightlyBreakdown nightly={type.nightly} />
          {error && <Alert type="error" messages={error} />}
          {!free && !error && <Loading />}
          {free && (
            <fieldset className="room-options">
              <legend className="sr-only">{t('booking.choose.pickRoom', { type: type.name })}</legend>
              {free.filter((r) => !takenIds.includes(r.id)).map((room) => (
                <label key={room.id} className={`room-option ${roomId === room.id ? 'room-option--active' : ''}`}>
                  <input type="radio" name={`room-${index}`} value={room.id} checked={roomId === room.id} onChange={() => setRoomId(room.id)} />
                  <DoorOpen size={20} aria-hidden="true" />
                  <span>
                    <strong>{t('booking.choose.roomNumber', { number: room.number, floor: room.floor })}</strong>
                    {room.notes && <span className="muted small">{room.notes}</span>}
                  </span>
                </label>
              ))}
            </fieldset>
          )}

          {/* c) Huéspedes en esta habitación (solo si reserva varias) */}
          {!single && (
            <Field label={t('booking.choose.guestsInRoom')} hint={t('booking.choose.guestsInRoomHint', { max: type.capacity })}>
              {(p) => (
                <select {...p} className="select" value={Math.min(guests, maxGuests)} onChange={(e) => setGuests(Number(e.target.value))}>
                  {Array.from({ length: maxGuests }, (_, i) => i + 1).map((n) => (
                    <option key={n} value={n}>{t('common.guestsCount', { count: n })}</option>
                  ))}
                </select>
              )}
            </Field>
          )}

          <div className="actions">
            <button type="button" className="btn btn--primary" disabled={!roomId} onClick={confirm}>
              {t('booking.choose.confirmRoom')}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
