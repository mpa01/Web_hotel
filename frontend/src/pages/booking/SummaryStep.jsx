import { useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Clock, LogIn, ShieldCheck, UserPlus } from 'lucide-react';
import { BookingSteps, NightlyBreakdown, StaySummary } from '../../components/booking.jsx';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { useAuth } from '../../context/AuthContext.jsx';
import { useBooking } from '../../context/BookingContext.jsx';
import { reservationsApi } from '../../api/endpoints.js';
import { errorMessages } from '../../utils/apiErrors.js';
import { addDays, formatDate, formatMoney } from '../../utils/format.js';
import { detailsSchema, LIMITS } from '../../utils/validation/schemas.js';

/**
 * Paso 4: datos del cliente y resumen. Hay que estar registrado para reservar:
 * si no hay sesión, se ofrece entrar o crear cuenta y se vuelve aquí después
 * (lo elegido se conserva en sessionStorage).
 */
export default function SummaryStep() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const { user } = useAuth();
  const booking = useBooking();
  const { stay, roomsCount, selections } = booking;
  const [serverErrors, setServerErrors] = useState(null);
  useDocumentTitle(t('booking.steps.summary'));

  const {
    register,
    handleSubmit,
    watch,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(detailsSchema),
    defaultValues: { special_requests: booking.specialRequests },
  });

  if (!stay.check_in) return <Navigate to="/reservar" replace />;
  if (!roomsCount || selections.some((s) => !s)) return <Navigate to="/reservar/eleccion" replace />;

  const total = selections.reduce((sum, s) => sum + Number(s.price_total), 0);
  const lang = i18n.language;
  // Cancelación gratuita hasta 72 h antes de las 13:00 del día de llegada = 3 días antes a las 13:00.
  const freeUntil = formatDate(addDays(stay.check_in, -3), lang);
  const back = encodeURIComponent('/reservar/resumen');
  const requestsLength = watch('special_requests')?.length ?? 0;

  async function onSubmit({ special_requests }) {
    setServerErrors(null);
    booking.setSpecialRequests(special_requests ?? '');
    try {
      const reservation = await reservationsApi.create({
        check_in: stay.check_in,
        check_out: stay.check_out,
        rooms: selections.map((s) => ({ room_id: s.room_id, guests: s.guests })),
        special_requests: special_requests?.trim() || null,
      });
      booking.reset();
      navigate(`/reservar/pago/${reservation.code}`, { replace: true });
    } catch (e) {
      // Si otra persona ha reservado una de las habitaciones mientras tanto,
      // se quita esa elección para que el cliente escoja otra.
      const fieldErrors = e.response?.data?.errors ?? {};
      Object.keys(fieldErrors).forEach((key) => {
        const match = key.match(/^rooms\.(\d+)\.room_id$/);
        if (match) booking.setSelection(Number(match[1]), null);
      });
      setServerErrors(errorMessages(e, t));
    }
  }

  return (
    <section className="section">
      <div className="container">
        <BookingSteps current="summary" />
        <StaySummary stay={stay} roomsCount={roomsCount} />
        <h1>{t('booking.summary.title')}</h1>

        <div className="summary-layout">
          <div className="stack">
            {/* Datos del cliente */}
            <div className="panel">
              <h2 className="h-small">{t('booking.summary.yourDetails')}</h2>
              {user ? (
                <dl className="data-list">
                  <dt>{t('fields.name')}</dt>
                  <dd>{user.name}</dd>
                  <dt>{t('fields.email')}</dt>
                  <dd>{user.email}</dd>
                  <dt>{t('fields.phone')}</dt>
                  <dd>{user.phone || <Link to="/perfil">{t('booking.summary.addPhone')}</Link>}</dd>
                </dl>
              ) : (
                <div className="stack">
                  <p className="muted">{t('booking.summary.loginNeeded')}</p>
                  <div className="actions actions--start">
                    <Link to={`/entrar?volver=${back}`} className="btn btn--primary">
                      <LogIn size={18} aria-hidden="true" /> {t('nav.login')}
                    </Link>
                    <Link to={`/registro?volver=${back}`} className="btn btn--secondary">
                      <UserPlus size={18} aria-hidden="true" /> {t('auth.register.submit')}
                    </Link>
                  </div>
                </div>
              )}
            </div>

            {/* Peticiones especiales */}
            <form id="booking-form" className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
              <Field
                label={t('booking.summary.requests')}
                hint={`${t('booking.summary.requestsHint')} (${requestsLength}/${LIMITS.specialRequestsMax})`}
                error={errors.special_requests?.message}
              >
                {(p) => <textarea {...p} className="textarea" maxLength={LIMITS.specialRequestsMax} {...register('special_requests')} />}
              </Field>
            </form>

            <ul className="policy-list policy-list--compact">
              <li><Clock aria-hidden="true" /><span>{t('policy.times', { in: '13:00', out: '11:00' })}</span></li>
              <li><ShieldCheck aria-hidden="true" /><span>{t('booking.summary.freeUntil', { date: freeUntil })}</span></li>
            </ul>
          </div>

          {/* Resumen del precio */}
          <aside className="panel summary-box" aria-labelledby="summary-title">
            <h2 id="summary-title" className="h-small">{t('booking.summary.yourStay')}</h2>
            <p className="small muted">
              {formatDate(stay.check_in, lang)} → {formatDate(stay.check_out, lang)}
            </p>
            <ul className="summary-rooms">
              {selections.map((s, i) => (
                <li key={s.room_id}>
                  <div className="summary-rooms__row">
                    <span>
                      <strong>{s.typeName}</strong>
                      <span className="muted small"> · {t('booking.choose.roomNumber', { number: s.number, floor: s.floor })}</span>
                      <br />
                      <span className="muted small">{t('common.guestsCount', { count: s.guests })}</span>
                    </span>
                    <span>{formatMoney(s.price_total, lang)}</span>
                  </div>
                  <NightlyBreakdown nightly={s.nightly} />
                  {i < selections.length - 1 && <hr />}
                </li>
              ))}
            </ul>
            <p className="price price--total">
              <span className="price__label">{t('booking.total')}</span>
              <span className="price__value">{formatMoney(total, lang)}</span>
            </p>
            <p className="muted small">{t('booking.summary.vat')}</p>

            {serverErrors && (
              <Alert type="error" messages={serverErrors}>
                <Link to="/reservar/eleccion">{t('booking.summary.pickAgain')}</Link>
              </Alert>
            )}

            <button type="submit" form="booking-form" className="btn btn--primary btn--block" disabled={!user || isSubmitting}>
              {isSubmitting ? t('common.sending') : t('booking.summary.submit')}
            </button>
            <p className="muted small center">{t('booking.summary.holdNote')}</p>
          </aside>
        </div>
      </div>
    </section>
  );
}
