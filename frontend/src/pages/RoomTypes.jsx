import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import RoomTypeCard from '../components/RoomTypeCard.jsx';
import { Alert, Loading, useDocumentTitle } from '../components/ui.jsx';
import { catalogApi } from '../api/endpoints.js';
import { errorMessages } from '../utils/apiErrors.js';

/** Listado de todos los tipos de habitación. */
export default function RoomTypes() {
  const { t, i18n } = useTranslation();
  const [types, setTypes] = useState(null);
  const [error, setError] = useState(null);
  useDocumentTitle(t('rooms.title'));

  useEffect(() => {
    setError(null);
    catalogApi.roomTypes().then(setTypes).catch((e) => setError(errorMessages(e, t)));
  }, [i18n.language, t]);

  return (
    <section className="section">
      <div className="container">
        <header className="page-head">
          <span className="eyebrow">{t('rooms.eyebrow')}</span>
          <h1>{t('rooms.title')}</h1>
          <p className="muted">{t('rooms.lead')}</p>
        </header>

        {error && <Alert type="error" messages={error} />}
        {!types && !error && <Loading />}
        {types && (
          <div className="grid grid--2 grid--3">
            {types.map((type) => (
              <RoomTypeCard key={type.slug} type={type} price={type.from_price} headingLevel={2}>
                <Link to={`/habitaciones/${type.slug}`} className="btn btn--secondary btn--small">
                  {t('rooms.details')}
                </Link>
              </RoomTypeCard>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}
