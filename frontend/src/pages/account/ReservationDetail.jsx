import { useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext.jsx';
import { useTranslation } from 'react-i18next';
import { ArrowLeft, Clock, ShieldCheck } from 'lucide-react';
import { NightlyBreakdown } from '../../components/booking.jsx';
import { Alert, Loading, StatusBadge, useDocumentTitle } from '../../components/ui.jsx';
import { reservationsApi } from '../../api/endpoints.js';
import { errorMessages } from '../../utils/apiErrors.js';
import { formatDate, formatDateTime, formatMoney } from '../../utils/format.js';
import NotFound from '../NotFound.jsx';

/**
 * Detalle de una reserva y cancelación.
 * Antes de cancelar se pide a la API cuánto se devolvería (100 % o 75 %) y el
 * cliente lo confirma.
 */
export default function ReservationDetail() {
  const { code } = useParams();
  const { t, i18n } = useTranslation();
  const { user } = useAuth();
  const [params] = useSearchParams();
  const justPaid = params.get('pagada') === '1';
  const [reservation, setReservation] = useState(null);
  const [error, setError] = useState(null);
  const [notFound, setNotFound] = useState(false);
  const [quote, setQuote] = useState(null);
  const [busy, setBusy] = useState(false);
  const [cancelled, setCancelled] = useState(false);
  useDocumentTitle(code);

  useEffect(() => {
    reservationsApi
      .get(code)
      .then(setReservation)
      .catch((e) => (e.response?.status === 404 ? setNotFound(true) : setError(errorMessages(e, t))));
  }, [code, i18n.language, t]);

  async function askCancel() {
    setBusy(true);
    setError(null);
    try {
      setQuote(await reservationsApi.cancellationQuote(code));
    } catch (e) {
      setError(errorMessages(e, t));
    } finally {
      setBusy(false);
    }
  }

  async function confirmCancel() {
    setBusy(true);
    setError(null);
    try {
      setReservation(await reservationsApi.cancel(code));
      setQuote(null);
      setCancelled(true);
      window.scrollTo({ top: 0, behavior: 'smooth' }); // el aviso de éxito está arriba
    } catch (e) {
      setError(errorMessages(e, t));
    } finally {
      setBusy(false);
    }
  }

  if (notFound) return <NotFound />;
  if (!reservation) return error ? <div className="container section"><Alert type="error" messages={error} /></div> : <Loading />;

  const lang = i18n.language;
  const r = reservation;
  const pending = r.status === 'pending_payment' && !r.is_expired;

  return (
    <section className="section">
      <div className="container narrow stack">
        <Link to="/mis-reservas" className="back-link">
          <ArrowLeft size={18} aria-hidden="true" /> {t('reservations.title')}
        </Link>

        <div className="reservation-head">
          <h1 className="code code--big">{r.code}</h1>
          <StatusBadge status={r.status} expired={r.is_expired} />
        </div>

        {/* Confirmación después de pagar (PaymentStep lleva aquí con ?pagada=1) */}
        {justPaid && r.status === 'confirmed' && (
          <Alert type="success" title={t('reservations.paidTitle')}>
            <p>{t('reservations.paidText', { email: user?.email })}</p>
          </Alert>
        )}

        {cancelled && (
          <Alert type="success" title={t('reservations.cancelledOk')}>
            {Number(r.refunded_amount) > 0 && <p>{t('reservations.refundInfo', { amount: formatMoney(r.refunded_amount, lang) })}</p>}
          </Alert>
        )}
        {error && <Alert type="error" messages={error} />}

        {pending && (
          <Alert type="warning" title={t('reservations.pendingTitle')}>
            <p>{t('reservations.pendingText', { time: formatDateTime(r.expires_at, lang) })}</p>
            <Link to={`/reservar/pago/${r.code}`}>{t('reservations.goToPayment')}</Link>
          </Alert>
        )}

        <div className="panel stack">
          <dl className="data-list">
            <dt>{t('reservations.arrival')}</dt>
            <dd>{formatDate(r.check_in, lang)} · {t('reservations.from', { time: r.check_in_time })}</dd>
            <dt>{t('reservations.departure')}</dt>
            <dd>{formatDate(r.check_out, lang)} · {t('reservations.until', { time: r.check_out_time })}</dd>
            <dt>{t('reservations.stay')}</dt>
            <dd>{t('common.nightsCount', { count: r.nights })} · {t('common.guestsCount', { count: r.guests })}</dd>
            {r.special_requests && (
              <>
                <dt>{t('booking.summary.requests')}</dt>
                {/* Texto escrito por el cliente: React lo escapa, nunca se interpreta como HTML. */}
                <dd className="pre-line">{r.special_requests}</dd>
              </>
            )}
          </dl>

          <ul className="summary-rooms">
            {r.rooms.map((room) => (
              <li key={room.number}>
                <div className="summary-rooms__row">
                  <span>
                    <strong>{room.room_type.name}</strong>
                    <span className="muted small"> · {t('booking.choose.roomNumber', { number: room.number, floor: room.floor })}</span>
                    <br />
                    <span className="muted small">{t('common.guestsCount', { count: room.guests })}</span>
                  </span>
                  <span>{formatMoney(room.price_total, lang)}</span>
                </div>
                <NightlyBreakdown nightly={room.nightly} />
              </li>
            ))}
          </ul>

          <div className="amounts">
            <p className="price price--total">
              <span className="price__label">{t('booking.total')}</span>
              <span className="price__value">{formatMoney(r.total_amount, lang)}</span>
            </p>
            {r.status === 'cancelled' && (
              <>
                <p className="amounts__row"><span>{t('reservations.penalty')}</span><span>{formatMoney(r.penalty_amount, lang)}</span></p>
                <p className="amounts__row"><span>{t('reservations.refunded')}</span><span>{formatMoney(r.refunded_amount, lang)}</span></p>
              </>
            )}
          </div>
        </div>

        <ul className="policy-list policy-list--compact">
          <li><Clock aria-hidden="true" /><span>{t('policy.times', { in: r.check_in_time, out: r.check_out_time })}</span></li>
          <li><ShieldCheck aria-hidden="true" /><span>{t('reservations.freeUntil', { time: formatDateTime(r.free_cancellation_until, lang) })}</span></li>
        </ul>

        {/* Cancelación en dos pasos: ver importes → confirmar */}
        {r.can_cancel && !quote && (
          <button type="button" className="btn btn--danger" onClick={askCancel} disabled={busy}>
            {t('reservations.cancel')}
          </button>
        )}
        {quote && (
          <div className="panel cancel-box" role="region" aria-labelledby="cancel-title">
            <h2 id="cancel-title" className="h-small">{t('reservations.cancelTitle')}</h2>
            {Number(quote.paid) === 0 ? (
              <p>{t('reservations.cancelNothingPaid')}</p>
            ) : quote.free ? (
              <p>{t('reservations.cancelFree', { amount: formatMoney(quote.refund, lang) })}</p>
            ) : (
              <p>{t('reservations.cancelLate', { penalty: formatMoney(quote.penalty, lang), refund: formatMoney(quote.refund, lang) })}</p>
            )}
            <div className="actions actions--start">
              <button type="button" className="btn btn--danger" onClick={confirmCancel} disabled={busy}>
                {busy ? t('common.sending') : t('reservations.cancelConfirm')}
              </button>
              <button type="button" className="btn btn--secondary" onClick={() => setQuote(null)} disabled={busy}>
                {t('reservations.keep')}
              </button>
            </div>
          </div>
        )}
      </div>
    </section>
  );
}
