import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { ArrowRight, CalendarDays } from 'lucide-react';
import { Alert, Loading, StatusBadge, useDocumentTitle } from '../../components/ui.jsx';
import { reservationsApi } from '../../api/endpoints.js';
import { errorMessages } from '../../utils/apiErrors.js';
import { formatDate, formatMoney, todayInHotel } from '../../utils/format.js';

/** «Mis reservas»: próximas arriba y, debajo, las pasadas y canceladas. */
export default function MyReservations() {
  const { t, i18n } = useTranslation();
  const [list, setList] = useState(null);
  const [error, setError] = useState(null);
  useDocumentTitle(t('reservations.title'));

  useEffect(() => {
    reservationsApi.list().then(setList).catch((e) => setError(errorMessages(e, t)));
  }, [i18n.language, t]);

  const today = todayInHotel();
  const isActive = (r) => ['pending_payment', 'confirmed', 'checked_in'].includes(r.status) && !r.is_expired && r.check_out >= today;
  // Próximas: de la más cercana a la más lejana. El resto: de la más reciente a la más antigua.
  const upcoming = (list ?? []).filter(isActive).sort((a, b) => a.check_in.localeCompare(b.check_in));
  const past = (list ?? []).filter((r) => !isActive(r));

  return (
    <section className="section">
      <div className="container">
        <header className="page-head">
          <h1>{t('reservations.title')}</h1>
        </header>

        {error && <Alert type="error" messages={error} />}
        {!list && !error && <Loading />}

        {list && list.length === 0 && (
          <div className="empty">
            <img src="/images/palms.svg" alt="" width="240" height="183" />
            <p>{t('reservations.empty')}</p>
            <Link to="/reservar" className="btn btn--primary">{t('nav.book')}</Link>
          </div>
        )}

        {upcoming.length > 0 && (
          <>
            <h2 className="h-small">{t('reservations.upcoming')}</h2>
            <ReservationList items={upcoming} />
          </>
        )}
        {past.length > 0 && (
          <>
            <h2 className="h-small list-gap">{t('reservations.past')}</h2>
            <ReservationList items={past} />
          </>
        )}
      </div>
    </section>
  );
}

function ReservationList({ items }) {
  const { t, i18n } = useTranslation();
  const lang = i18n.language;

  return (
    <ul className="reservation-list">
      {items.map((r) => (
        <li key={r.code} className="panel reservation-item">
          <div className="reservation-item__main">
            <div className="reservation-head">
              <span className="code">{r.code}</span>
              <StatusBadge status={r.status} expired={r.is_expired} />
            </div>
            <p className="reservation-item__dates">
              <CalendarDays size={18} aria-hidden="true" />
              {formatDate(r.check_in, lang)} → {formatDate(r.check_out, lang)}
              <span className="muted"> · {t('common.nightsCount', { count: r.nights })}</span>
            </p>
            <p className="muted small">
              {r.rooms.map((room) => `${room.room_type.name} (${room.number})`).join(' · ')}
            </p>
          </div>
          <div className="reservation-item__side">
            <span className="price__value">{formatMoney(r.total_amount, lang)}</span>
            <Link to={`/mis-reservas/${r.code}`} className="btn btn--secondary btn--small">
              {t('reservations.view')} <ArrowRight size={16} aria-hidden="true" />
            </Link>
          </div>
        </li>
      ))}
    </ul>
  );
}
