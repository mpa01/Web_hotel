import { useEffect } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Search } from 'lucide-react';
import { Field } from './ui.jsx';
import { LIMITS, staySchema } from '../utils/validation/schemas.js';
import { addDays, nightsBetween, todayInHotel } from '../utils/format.js';

/**
 * Buscador: fechas de llegada y salida, y número de huéspedes.
 * Se usa en la portada y en el primer paso del flujo de reserva.
 */
export default function SearchForm({ initial, onSearch, submitLabel }) {
  const { t } = useTranslation();
  const today = todayInHotel();

  const {
    register,
    handleSubmit,
    watch,
    setValue,
    getValues,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(staySchema),
    defaultValues: {
      check_in: initial?.check_in || addDays(today, 7),
      check_out: initial?.check_out || addDays(today, 10),
      guests: initial?.guests || 2,
    },
  });

  // Si la llegada pasa a ser igual o posterior a la salida, mueve la salida al día siguiente.
  const checkIn = watch('check_in');
  useEffect(() => {
    const out = getValues('check_out');
    if (checkIn && (!out || out <= checkIn)) setValue('check_out', addDays(checkIn, 1));
  }, [checkIn, getValues, setValue]);

  const nights = nightsBetween(checkIn, watch('check_out'));

  return (
    <form className="search" onSubmit={handleSubmit(onSearch)} noValidate>
      <div className="search__fields">
        <Field label={t('search.checkIn')} error={errors.check_in?.message}>
          {(p) => (
            <input
              {...p}
              type="date"
              className="input"
              min={today}
              max={addDays(today, LIMITS.maxDaysAhead)}
              {...register('check_in')}
            />
          )}
        </Field>
        <Field label={t('search.checkOut')} error={errors.check_out?.message}>
          {(p) => (
            <input
              {...p}
              type="date"
              className="input"
              min={checkIn ? addDays(checkIn, 1) : today}
              max={checkIn ? addDays(checkIn, LIMITS.maxNights) : undefined}
              {...register('check_out')}
            />
          )}
        </Field>
        <Field label={t('search.guests')} error={errors.guests?.message}>
          {(p) => (
            <select {...p} className="select" {...register('guests')}>
              {Array.from({ length: 10 }, (_, i) => i + 1).map((n) => (
                <option key={n} value={n}>
                  {t('common.guestsCount', { count: n })}
                </option>
              ))}
            </select>
          )}
        </Field>
      </div>
      <div className="search__footer">
        <span className="muted small" aria-live="polite">
          {nights > 0 && t('common.nightsCount', { count: nights })}
        </span>
        <button type="submit" className="btn btn--primary">
          <Search size={18} aria-hidden="true" /> {submitLabel ?? t('search.submit')}
        </button>
      </div>
    </form>
  );
}
