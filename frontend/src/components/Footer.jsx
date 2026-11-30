import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { Clock, MapPin, ShieldCheck } from 'lucide-react';

/** Pie de página con horarios, política de cancelación y enlaces. */
export default function Footer() {
  const { t } = useTranslation();

  return (
    <footer className="footer">
      <div className="container footer__grid">
        <div>
          <p className="footer__brand">AI Hotels</p>
          <p className="footer__text">{t('footer.tagline')}</p>
          <p className="footer__text footer__row">
            <MapPin size={16} aria-hidden="true" /> {t('footer.address')}
          </p>
        </div>
        <div>
          <p className="footer__title">{t('footer.stay')}</p>
          <p className="footer__text footer__row">
            <Clock size={16} aria-hidden="true" /> {t('policy.times', { in: '13:00', out: '11:00' })}
          </p>
          <p className="footer__text footer__row">
            <ShieldCheck size={16} aria-hidden="true" /> {t('policy.freeShort')}
          </p>
        </div>
        <nav aria-label={t('footer.links')}>
          <p className="footer__title">{t('footer.links')}</p>
          <ul className="footer__links">
            <li><Link to="/habitaciones">{t('nav.rooms')}</Link></li>
            <li><Link to="/reservar">{t('nav.book')}</Link></li>
            <li><Link to="/mis-reservas">{t('nav.myReservations')}</Link></li>
          </ul>
        </nav>
      </div>
      <div className="container footer__bottom">
        © {new Date().getFullYear()} AI Hotels · {t('footer.demo')}
      </div>
    </footer>
  );
}
