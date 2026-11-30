import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { ArrowLeft, BedDouble, Maximize2, Users } from 'lucide-react';
import AmenityIcon from '../components/AmenityIcon.jsx';
import { Alert, Loading, useDocumentTitle } from '../components/ui.jsx';
import { catalogApi } from '../api/endpoints.js';
import { errorMessages } from '../utils/apiErrors.js';
import { formatMoney } from '../utils/format.js';
import NotFound from './NotFound.jsx';

/** Detalle de un tipo de habitación: galería, descripción, servicios y precio. */
export default function RoomTypeDetail() {
  const { slug } = useParams();
  const { t, i18n } = useTranslation();
  const [type, setType] = useState(null);
  const [error, setError] = useState(null);
  const [notFound, setNotFound] = useState(false);
  const [active, setActive] = useState(0);
  useDocumentTitle(type?.name);

  useEffect(() => {
    setError(null);
    catalogApi
      .roomType(slug)
      .then((data) => {
        setType(data);
        setActive(0);
      })
      .catch((e) => (e.response?.status === 404 ? setNotFound(true) : setError(errorMessages(e, t))));
  }, [slug, i18n.language, t]);

  if (notFound) return <NotFound />;
  if (error) return <div className="container section"><Alert type="error" messages={error} /></div>;
  if (!type) return <Loading />;

  const images = type.images ?? [];

  return (
    <section className="section">
      <div className="container">
        <Link to="/habitaciones" className="back-link">
          <ArrowLeft size={18} aria-hidden="true" /> {t('rooms.back')}
        </Link>

        <div className="detail">
          <div className="gallery">
            {images[active] && (
              <img className="gallery__main" src={images[active].url} alt={t('rooms.imageAlt', { name: type.name, n: active + 1 })} width="800" height="560" />
            )}
            {images.length > 1 && (
              <div className="gallery__thumbs" role="group" aria-label={t('rooms.gallery')}>
                {images.map((img, i) => (
                  <button
                    key={img.url}
                    type="button"
                    className="gallery__thumb"
                    aria-pressed={i === active}
                    onClick={() => setActive(i)}
                  >
                    <img src={img.url} alt={t('rooms.imageAlt', { name: type.name, n: i + 1 })} width="160" height="112" />
                  </button>
                ))}
              </div>
            )}
          </div>

          <div className="detail__info">
            <h1>{type.name}</h1>
            <p className="detail__facts">
              <span><Users size={18} aria-hidden="true" /> {t('room.capacity', { count: type.capacity })}</span>
              <span><Maximize2 size={18} aria-hidden="true" /> {type.size_m2} m²</span>
              <span><BedDouble size={18} aria-hidden="true" /> {type.bed_description}</span>
            </p>
            <p className="detail__lead">{type.short_description}</p>
            <p>{type.description}</p>

            <div className="panel detail__book">
              <p className="price">
                <span className="price__label">{t('room.fromPerNight')}</span>
                <span className="price__value">{formatMoney(type.from_price, i18n.language)}</span>
              </p>
              <p className="muted small">{t('room.priceNote')}</p>
              <Link to="/reservar" className="btn btn--primary btn--block">{t('room.checkAvailability')}</Link>
            </div>
          </div>
        </div>

        <h2 className="detail__subtitle">{t('room.amenities')}</h2>
        <ul className="amenities">
          {type.amenities.map((a) => (
            <li key={a.code}>
              <AmenityIcon icon={a.icon} /> {a.name}
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
