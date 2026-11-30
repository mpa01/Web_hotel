import { useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import SearchForm from '../../components/SearchForm.jsx';
import { BookingSteps } from '../../components/booking.jsx';
import { useDocumentTitle } from '../../components/ui.jsx';
import { useBooking } from '../../context/BookingContext.jsx';

/** Paso 1: fechas de llegada y salida y número de huéspedes. */
export default function StayStep() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const booking = useBooking();
  useDocumentTitle(t('booking.steps.stay'));

  function handleSearch(stay) {
    booking.setStay(stay);
    navigate('/reservar/habitaciones');
  }

  return (
    <section className="section">
      <div className="container narrow">
        <BookingSteps current="stay" />
        <h1>{t('booking.stay.title')}</h1>
        <p className="muted">{t('booking.stay.lead')}</p>
        <div className="panel">
          <SearchForm initial={booking.stay} onSearch={handleSearch} submitLabel={t('common.continue')} />
        </div>
      </div>
    </section>
  );
}
