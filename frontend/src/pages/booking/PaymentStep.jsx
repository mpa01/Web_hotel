import { useCallback, useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { CreditCard, Hourglass, Lock } from 'lucide-react';
import { BookingSteps, Countdown } from '../../components/booking.jsx';
import { Alert, Field, Loading, StatusBadge, useDocumentTitle } from '../../components/ui.jsx';
import { reservationsApi } from '../../api/endpoints.js';
import { applyServerErrors, errorMessages } from '../../utils/apiErrors.js';
import { formatDate, formatMoney } from '../../utils/format.js';
import { cardBrand, cardDigits, cardSchema, formatCardNumber, formatExpiry, parseExpiry } from '../../utils/validation/card.js';

/**
 * Paso 5: pago con la pasarela SIMULADA (no se cobra nada real).
 *
 * La reserva está «pendiente de pago» y retiene las habitaciones 15 minutos.
 * Si el banco rechaza la tarjeta, se puede probar con otra mientras dure la
 * retención. Al pagar, la reserva queda confirmada y llega el email de
 * confirmación (al Buzón de pruebas del panel).
 *
 * El número de tarjeta solo se envía a la API para el pago: no se guarda en
 * el navegador ni en la base de datos (allí solo quedan la marca y los 4 últimos dígitos).
 */
export default function PaymentStep() {
  const { code } = useParams();
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const [reservation, setReservation] = useState(null);
  const [loadError, setLoadError] = useState(null);
  const [expired, setExpired] = useState(false);
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('booking.steps.payment'));

  const {
    register,
    handleSubmit,
    setValue,
    watch,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({ resolver: zodResolver(cardSchema), defaultValues: { holder: '', number: '', expiry: '', cvc: '' } });

  useEffect(() => {
    reservationsApi
      .get(code)
      .then((r) => {
        setReservation(r);
        setExpired(r.is_expired);
      })
      .catch((e) => setLoadError(errorMessages(e, t)));
  }, [code, t]);

  const handleExpire = useCallback(() => setExpired(true), []);

  async function onSubmit({ holder, number, expiry, cvc }) {
    setFormErrors(null);
    try {
      await reservationsApi.pay(code, { holder, number: cardDigits(number), cvc, ...parseExpiry(expiry) });
      navigate(`/mis-reservas/${code}?pagada=1`, { replace: true });
    } catch (e) {
      const data = e.response?.data?.errors ?? {};
      // Los campos de caducidad del servidor se muestran en el campo «expiry».
      if (data.exp_month || data.exp_year) setError('expiry', { type: 'server', message: (data.exp_month ?? data.exp_year)[0] });
      const rest = applyServerErrors(e, setError, ['holder', 'number', 'cvc'], t).filter(
        (m) => ![...(data.exp_month ?? []), ...(data.exp_year ?? [])].includes(m),
      );
      setFormErrors(rest.length ? rest : null);
      if (data.reservation) setExpired(true);
    }
  }

  if (loadError) return <div className="container section"><Alert type="error" messages={loadError} /></div>;
  if (!reservation) return <Loading />;
  // Ya pagada (o cancelada): se ve en el detalle.
  if (reservation.status !== 'pending_payment') return <Navigate to={`/mis-reservas/${code}`} replace />;

  const lang = i18n.language;
  const brand = cardBrand(cardDigits(watch('number')));
  const total = formatMoney(reservation.total_amount, lang);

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
            <StatusBadge status={reservation.status} expired={expired} />
          </div>
          <p>
            {formatDate(reservation.check_in, lang)} → {formatDate(reservation.check_out, lang)} ·{' '}
            {t('common.roomsCount', { count: reservation.rooms.length })} · {t('common.guestsCount', { count: reservation.guests })}
          </p>
          <p className="price price--total">
            <span className="price__label">{t('payment.toPay')}</span>
            <span className="price__value">{total}</span>
          </p>

          {expired ? (
            <>
              <Alert type="warning" title={t('payment.expiredTitle')}>
                <p className="payment-note"><Hourglass size={18} aria-hidden="true" /> {t('payment.expiredText')}</p>
              </Alert>
              <div className="actions actions--start">
                <Link to="/reservar" className="btn btn--primary">{t('payment.searchAgain')}</Link>
              </div>
            </>
          ) : (
            <>
              <Countdown until={reservation.expires_at} onExpire={handleExpire} />

              <form className="form card-form" onSubmit={handleSubmit(onSubmit)} noValidate autoComplete="on">
                <Alert type="error" messages={formErrors} />

                <Field label={t('payment.holder')} error={errors.holder?.message}>
                  {(p) => <input {...p} className="input" autoComplete="cc-name" maxLength={100} {...register('holder')} />}
                </Field>

                <Field label={t('payment.number')} error={errors.number?.message}>
                  {(p) => {
                    const reg = register('number');
                    return (
                      <div className="input-icon">
                        <CreditCard size={18} aria-hidden="true" />
                        <input
                          {...p}
                          {...reg}
                          className="input"
                          inputMode="numeric"
                          autoComplete="cc-number"
                          placeholder="1234 5678 9012 3456"
                          maxLength={23}
                          onChange={(e) => {
                            setValue('number', formatCardNumber(e.target.value), { shouldValidate: !!errors.number });
                          }}
                        />
                        {/* La marca va dentro del campo para que la página no salte al escribir. */}
                        {brand && <span className="input-icon__brand" aria-live="polite">{brand}</span>}
                      </div>
                    );
                  }}
                </Field>

                <div className="form-row form-row--2">
                  <Field label={t('payment.expiry')} error={errors.expiry?.message} hint={t('payment.expiryHint')}>
                    {(p) => {
                      const reg = register('expiry');
                      return (
                        <input
                          {...p}
                          {...reg}
                          className="input"
                          inputMode="numeric"
                          autoComplete="cc-exp"
                          placeholder={t('payment.expiryPlaceholder')}
                          maxLength={5}
                          onChange={(e) => setValue('expiry', formatExpiry(e.target.value), { shouldValidate: !!errors.expiry })}
                        />
                      );
                    }}
                  </Field>
                  <Field label="CVC" error={errors.cvc?.message} hint={t(brand === 'American Express' ? 'payment.cvcHint4' : 'payment.cvcHint3')}>
                    {(p) => (
                      <input {...p} className="input" inputMode="numeric" autoComplete="cc-csc" maxLength={4} {...register('cvc')} />
                    )}
                  </Field>
                </div>

                <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
                  <Lock size={18} aria-hidden="true" /> {isSubmitting ? t('payment.paying') : t('payment.pay', { amount: total })}
                </button>
                <p className="muted small center">{t('payment.secureNote')}</p>
              </form>

              <Alert type="info" title={t('payment.testTitle')}>
                <ul className="test-cards">
                  <li><code>4242 4242 4242 4242</code> → {t('payment.testOk')}</li>
                  <li><code>4000 0000 0000 0002</code> → {t('payment.testDeclined')}</li>
                  <li>{t('payment.testOther')}</li>
                </ul>
              </Alert>
            </>
          )}
        </div>
      </div>
    </section>
  );
}
