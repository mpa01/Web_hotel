import { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { addDays, todayInHotel } from '../../utils/format.js';
import { AdminHeader, Notice, STATUS_LABELS, useLoad } from './shared.jsx';

/**
 * Calendario de ocupación (planning propio, sin librerías):
 * una fila por habitación y una columna por noche. Cada reserva es una barra
 * de color según su estado; los bloqueos se ven rayados.
 */
export default function Calendar() {
  useDocumentTitle('Panel · Calendario');
  const [from, setFrom] = useState(todayInHotel());
  const [days, setDays] = useState(14);
  const [typeId, setTypeId] = useState('');

  const types = useLoad(() => adminApi.roomTypes(), []);
  const { data, error, loading } = useLoad(
    () => adminApi.calendar({ from, days, room_type_id: typeId || undefined }),
    [from, days, typeId],
  );

  const dates = useMemo(() => Array.from({ length: days }, (_, i) => addDays(from, i)), [from, days]);
  const today = todayInHotel();

  return (
    <>
      <AdminHeader title="Calendario de ocupación" />

      <div className="filters">
        <div className="filters__nav">
          <button type="button" className="btn btn--secondary btn--small" onClick={() => setFrom(addDays(from, -days))} aria-label="Periodo anterior">
            <ChevronLeft size={18} aria-hidden="true" />
          </button>
          <button type="button" className="btn btn--secondary btn--small" onClick={() => setFrom(today)}>Hoy</button>
          <button type="button" className="btn btn--secondary btn--small" onClick={() => setFrom(addDays(from, days))} aria-label="Periodo siguiente">
            <ChevronRight size={18} aria-hidden="true" />
          </button>
        </div>
        <label className="field field--inline">
          <span>Desde</span>
          <input type="date" className="input" value={from} onChange={(e) => e.target.value && setFrom(e.target.value)} />
        </label>
        <label className="field field--inline">
          <span>Días</span>
          <select className="select" value={days} onChange={(e) => setDays(Number(e.target.value))}>
            {[7, 14, 31].map((n) => <option key={n} value={n}>{n}</option>)}
          </select>
        </label>
        <label className="field field--inline">
          <span>Tipo</span>
          <select className="select" value={typeId} onChange={(e) => setTypeId(e.target.value)}>
            <option value="">Todos</option>
            {types.data?.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
          </select>
        </label>
      </div>

      <ul className="legend" aria-label="Leyenda">
        {['pending_payment', 'confirmed', 'checked_in', 'completed', 'no_show'].map((s) => (
          <li key={s}><span className={`legend__swatch stay--${s}`} /> {STATUS_LABELS[s]}</li>
        ))}
        <li><span className="legend__swatch cal-block" /> Bloqueo</li>
      </ul>

      {error && <Notice errors={error} />}
      {loading && !data && <Loading />}
      {data && <Grid data={data} dates={dates} today={today} />}
    </>
  );
}

/** Cuadrícula: CSS grid con la columna de habitaciones fija y una columna por noche. */
function Grid({ data, dates, today }) {
  const index = (iso) => dates.indexOf(iso);
  const lastDate = dates[dates.length - 1];

  /** Columna de inicio y número de columnas de un rango de noches [start, endExclusive). */
  function span(start, endExclusive) {
    const first = start < dates[0] ? 0 : index(start);
    const lastNight = addDays(endExclusive, -1);
    const last = lastNight > lastDate ? dates.length - 1 : index(lastNight);
    return { col: first + 2, span: last - first + 1, cutStart: start < dates[0], cutEnd: lastNight > lastDate };
  }

  // Columnas de 48 px como mínimo; si sobra sitio, se reparten. El nombre del
  // cliente se recorta (sale entero al pasar el ratón) para que no ensanche los días.
  const style = {
    gridTemplateColumns: `140px repeat(${dates.length}, minmax(48px, 1fr))`,
    minWidth: `${140 + dates.length * 48}px`,
  };

  return (
    <div className="cal-scroll" role="region" aria-label="Calendario" tabIndex={0}>
      <div className="cal" style={style}>
        {/* Cabecera de días */}
        <div className="cal__corner">Habitación</div>
        {dates.map((d) => {
          const dt = new Date(`${d}T00:00:00Z`);
          const weekend = [0, 6].includes(dt.getUTCDay());
          return (
            <div key={d} className={`cal__day ${weekend ? 'cal__day--weekend' : ''} ${d === today ? 'cal__day--today' : ''}`}>
              <span>{new Intl.DateTimeFormat('es-ES', { weekday: 'narrow', timeZone: 'UTC' }).format(dt)}</span>
              <strong>{dt.getUTCDate()}</strong>
            </div>
          );
        })}

        {/* Una fila por habitación */}
        {data.rooms.map((room, r) => {
          const row = r + 2;
          const stays = data.stays.filter((s) => s.room_id === room.id);
          const blocks = data.blocks.filter((b) => b.room_id === room.id || b.room_id === null);

          return (
            <div key={room.id} className="cal__row" style={{ display: 'contents' }}>
              <div className={`cal__room ${room.is_active ? '' : 'cal__room--off'}`} style={{ gridRow: row }}>
                <strong>{room.number}</strong>
                <span className="muted small">{room.room_type}{room.is_active ? '' : ' · inactiva'}</span>
              </div>
              {dates.map((d, i) => (
                <div key={d} className={`cal__cell ${d === today ? 'cal__cell--today' : ''}`} style={{ gridRow: row, gridColumn: i + 2 }} />
              ))}
              {blocks.map((b, i) => {
                const s = span(b.start_date, addDays(b.end_date, 1));
                return (
                  <div
                    key={`b${i}`}
                    className="cal-block"
                    style={{ gridRow: row, gridColumn: `${s.col} / span ${s.span}` }}
                    title={`Bloqueo: ${b.reason}`}
                  >
                    <span className="sr-only">Bloqueo: {b.reason}</span>
                  </div>
                );
              })}
              {stays.map((st) => {
                const s = span(st.check_in, st.check_out);
                return (
                  <Link
                    key={st.code}
                    to={`/admin/reservas/${st.code}`}
                    className={`cal-stay stay--${st.status} ${s.cutStart ? 'cal-stay--cut-start' : ''} ${s.cutEnd ? 'cal-stay--cut-end' : ''}`}
                    style={{ gridRow: row, gridColumn: `${s.col} / span ${s.span}` }}
                    title={`${st.code} · ${st.customer} · ${STATUS_LABELS[st.status]}`}
                  >
                    <span>{st.customer}</span>
                  </Link>
                );
              })}
            </div>
          );
        })}
      </div>
    </div>
  );
}
