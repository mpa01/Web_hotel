import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { Maximize2, Users } from 'lucide-react';
import AmenityIcon from './AmenityIcon.jsx';
import { formatMoney } from '../utils/format.js';

/**
 * Tarjeta de un tipo de habitación: imagen, nombre, capacidad, tamaño,
 * algunos servicios y precio. `children` permite añadir acciones (p. ej. «Elegir»).
 */
export default function RoomTypeCard({ type, priceLabel, price, children, headingLevel = 3 }) {
  const { t, i18n } = useTranslation();
  const Heading = `h${headingLevel}`;

  return (
    <article className="card room-card">
      <Link to={`/habitaciones/${type.slug}`} className="room-card__media" tabIndex={-1} aria-hidden="true">
        {type.cover_url && <img src={type.cover_url} alt="" loading="lazy" width="640" height="420" />}
      </Link>
      <div className="card__body room-card__body">
        <Heading className="room-card__title">
          <Link to={`/habitaciones/${type.slug}`}>{type.name}</Link>
        </Heading>
        <p className="room-card__meta muted small">
          <span><Users size={16} aria-hidden="true" /> {t('room.capacity', { count: type.capacity })}</span>
          <span><Maximize2 size={16} aria-hidden="true" /> {type.size_m2} m²</span>
        </p>
        <p className="room-card__desc">{type.short_description}</p>

        {type.amenities?.length > 0 && (
          <ul className="amenities amenities--compact" aria-label={t('room.amenities')}>
            {type.amenities.slice(0, 4).map((a) => (
              <li key={a.code}>
                <AmenityIcon icon={a.icon} size={16} /> {a.name}
              </li>
            ))}
          </ul>
        )}

        <div className="room-card__footer">
          {price != null && (
            <p className="price">
              <span className="price__label">{priceLabel ?? t('room.from')}</span>
              <span className="price__value">{formatMoney(price, i18n.language)}</span>
            </p>
          )}
          {children}
        </div>
      </div>
    </article>
  );
}
