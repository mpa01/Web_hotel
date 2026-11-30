import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { ArrowRight, Clock, HeartHandshake, ShieldCheck, Waves } from 'lucide-react';
import SearchForm from '../components/SearchForm.jsx';
import RoomTypeCard from '../components/RoomTypeCard.jsx';
import { Alert, Loading, useDocumentTitle } from '../components/ui.jsx';
import { useBooking } from '../context/BookingContext.jsx';
import { catalogApi } from '../api/endpoints.js';
import { errorMessages } from '../utils/apiErrors.js';

/** Portada: hero con buscador, ventajas, tipos de habitación y políticas. */
export default function Home() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const booking = useBooking();
  const [types, setTypes] = useState(null);
  const [error, setError] = useState(null);
  useDocumentTitle(t('home.title'));

  // Recarga los tipos al cambiar de idioma (los textos vienen traducidos de la API).
  useEffect(() => {
    catalogApi.roomTypes().then(setTypes).catch((e) => setError(errorMessages(e, t)));
  }, [i18n.language, t]);

  function handleSearch(stay) {
    booking.setStay(stay);
    navigate('/reservar/habitaciones');
  }

  const features = [
    { icon: Waves, key: 'beach' },
    { icon: HeartHandshake, key: 'couples' },
    { icon: ShieldCheck, key: 'cancel' },
  ];

  return (
    <>
      <section className="hero">
        <div className="container hero__inner">
          <div className="hero__text">
            <span className="hero__tag">{t('home.tag')}</span>
            <h1>{t('home.headline')}</h1>
            <p className="hero__lead">{t('home.lead')}</p>
          </div>
          <img className="hero__art" src="/images/hero.svg" alt="" width="560" height="420" />
        </div>
        <div className="container">
          <div className="hero__search card">
            <div className="card__body">
              <h2 className="h-small">{t('home.searchTitle')}</h2>
              <SearchForm initial={booking.stay} onSearch={handleSearch} />
            </div>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container grid grid--3">
          {features.map(({ icon: Icon, key }) => (
            <div key={key} className="feature">
              <span className="feature__icon"><Icon aria-hidden="true" /></span>
              <h3>{t(`home.features.${key}.title`)}</h3>
              <p className="muted">{t(`home.features.${key}.text`)}</p>
            </div>
          ))}
        </div>
      </section>

      <section className="section section--soft">
        <div className="container">
          <div className="section-head">
            <div>
              <span className="eyebrow">{t('home.roomsEyebrow')}</span>
              <h2>{t('home.roomsTitle')}</h2>
            </div>
            <Link to="/habitaciones" className="btn btn--secondary">
              {t('home.allRooms')} <ArrowRight size={18} aria-hidden="true" />
            </Link>
          </div>
          {error && <Alert type="error" messages={error} />}
          {!types && !error && <Loading />}
          {types && (
            <div className="grid grid--2 grid--3">
              {types.slice(0, 3).map((type) => (
                <RoomTypeCard key={type.slug} type={type} price={type.from_price} />
              ))}
            </div>
          )}
        </div>
      </section>

      <section className="section">
        <div className="container policies">
          <div className="policies__art">
            <img src="/images/palms.svg" alt="" width="420" height="320" loading="lazy" />
          </div>
          <div>
            <span className="eyebrow">{t('home.policiesEyebrow')}</span>
            <h2>{t('home.policiesTitle')}</h2>
            <ul className="policy-list">
              <li>
                <Clock aria-hidden="true" />
                <span>{t('policy.times', { in: '13:00', out: '11:00' })}</span>
              </li>
              <li>
                <ShieldCheck aria-hidden="true" />
                <span>{t('policy.free')}</span>
              </li>
              <li>
                <ShieldCheck aria-hidden="true" />
                <span>{t('policy.late')}</span>
              </li>
            </ul>
          </div>
        </div>
      </section>
    </>
  );
}
