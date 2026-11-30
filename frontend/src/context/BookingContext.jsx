import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';

/**
 * Estado del flujo de reserva, compartido por todos sus pasos:
 *
 *   1. Fechas y huéspedes          → stay
 *   2. ¿1 o varias habitaciones?   → roomsCount
 *   3. Tipo y habitación concreta  → selections[i] = { slug, typeName, capacity, room_id, number, floor, guests, price_total }
 *   4. Datos y resumen             → specialRequests
 *
 * Se guarda en sessionStorage: si el cliente recarga la página o tiene que
 * iniciar sesión a mitad del proceso, no pierde lo que había elegido.
 */
const BookingContext = createContext(null);
const STORAGE_KEY = 'aih.booking';

const EMPTY = {
  stay: { check_in: '', check_out: '', guests: 2 },
  roomsCount: null,
  selections: [],
  specialRequests: '',
};

function load() {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY));
    return saved?.stay ? { ...EMPTY, ...saved } : EMPTY;
  } catch {
    return EMPTY;
  }
}

export function BookingProvider({ children }) {
  const [state, setState] = useState(load);

  useEffect(() => {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
      // Sin almacenamiento: el flujo funciona igual mientras no se recargue la página.
    }
  }, [state]);

  /** Nuevas fechas o huéspedes: lo elegido antes ya no vale. */
  const setStay = useCallback((stay) => {
    setState((s) => {
      const same =
        s.stay.check_in === stay.check_in &&
        s.stay.check_out === stay.check_out &&
        Number(s.stay.guests) === Number(stay.guests);
      return same ? s : { ...EMPTY, stay: { ...stay, guests: Number(stay.guests) } };
    });
  }, []);

  const setRoomsCount = useCallback((n) => {
    setState((s) => (s.roomsCount === n ? s : { ...s, roomsCount: n, selections: Array(n).fill(null) }));
  }, []);

  const setSelection = useCallback((index, selection) => {
    setState((s) => {
      const selections = [...s.selections];
      selections[index] = selection;
      return { ...s, selections };
    });
  }, []);

  const setSpecialRequests = useCallback((text) => setState((s) => ({ ...s, specialRequests: text })), []);

  /** Tras crear la reserva se vacía todo. */
  const reset = useCallback(() => setState(EMPTY), []);

  const value = useMemo(
    () => ({ ...state, setStay, setRoomsCount, setSelection, setSpecialRequests, reset }),
    [state, setStay, setRoomsCount, setSelection, setSpecialRequests, reset],
  );

  return <BookingContext.Provider value={value}>{children}</BookingContext.Provider>;
}

export function useBooking() {
  const ctx = useContext(BookingContext);
  if (!ctx) throw new Error('useBooking debe usarse dentro de <BookingProvider>');
  return ctx;
}
