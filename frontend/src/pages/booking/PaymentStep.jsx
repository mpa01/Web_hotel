import { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { CreditCard, Hourglass } from 'lucide-react';
import { BookingSteps, Countdown } from '../../components/booking.jsx';
import { Alert, Loading, StatusBadge, useDocumentTitle } from '../../components/ui.jsx';
import { reservationsApi } from '../../api/endpoints.js';
import { errorMessages } from '../../utils/apiErrors.js';
import { formatDate, formatMoney } from '../../utils/format.js';

/**
 * Paso 5: pago. La reserva ya existe en estado «pendiente de pago» y retiene
 * las habitaciones 15 minutos.
 *
 * FASE 3: pantalla provisional. El formulario de tarjeta simulado se añade en
 * la fase 5 (POST /api/reservations/{code}/pay).
 */
export default function PaymentStep() {
  const { code } = useParams();
  const { t, i18n } = useTranslation();
  const [reservation, setReservation] = useState(null);
  const [error, setError] = useState(null);
  const [expired, setExpired] = useState(false);
  useDocumentTitle(t('booking.steps.payment'));

  useEffect(() => {
    reservationsApi
      .get(code)
      .then((r) => {
        setReservation(r);
        setExpired(r.is_expired);
      })
      .catch((e) => setError(errorMessages(e, t)));
  }, [code, t]);

  const handleExpire = useCallback(() => setExpired(true), []);

  if (error) return <div className="container section"><Alert type="error" messages={error} /></div>;
  if (!reservation) return <Loading />;

  const lang = i18n.language;
  const pending = reservation.status === 'pending_payment' && !expired;

  return (
    <section className="section">
      <div className="container narrow">
        <BookingSteps current="payment" />
        <h1>{t('payment.title')}</h1>

        <div className="panel stack">
          <div className="reservation-head">
            <div>
              <p className="muted small">{t('reservations.code')}</p>
              <p className="code">{reservation.code}</p>
            </div>
            <StatusBadge status={reservation.status} expired={expired && reservation.status === 'pending_payment'} />
          </div>

          <p>
            {formatDate(reservation.check_in, lang)} → {formatDate(reservation.check_out, lang)} ·{' '}
            {t('common.roomsCount', { count: reservation.rooms.length })} · {t('common.guestsCount', { count: reservation.guests })}
          </p>
          <p className="price price--total">
            <span className="price__label">{t('payment.toPay')}</span>
            <span className="price__value">{formatMoney(reservation.total_amount, lang)}</span>
          </p>

          {pending && (
            <>
              <Countdown until={reservation.expires_at} onExpire={handleExpire} />
              <Alert type="info" title={t('payment.phaseTitle')}>
                <p className="payment-note">
                  <CreditCard size={18} aria-hidden="true" /> {t('payment.phaseText')}
                </p>
              </Alert>
            </>
          )}

          {expired && reservation.status === 'pending_payment' && (
            <Alert type="warning" title={t('payment.expiredTitle')}>
              <p className="payment-note">
                <Hourglass size={18} aria-hidden="true" /> {t('payment.expiredText')}
              </p>
            </Alert>
          )}

          <div className="actions actions--start">
            <Link to={`/mis-reservas/${reservation.code}`} className="btn btn--secondary">{t('payment.viewReservation')}</Link>
            {expired && <Link to="/reservar" className="btn btn--primary">{t('payment.searchAgain')}</Link>}
          </div>
        </div>
      </div>
    </section>
  );
}
