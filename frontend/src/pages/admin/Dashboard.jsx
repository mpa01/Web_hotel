import { Link } from 'react-router-dom';
import { BedDouble, LogIn, LogOut, Timer } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { AdminHeader, date, dateTime, Notice, StatusTag, useLoad } from './shared.jsx';

/** Portada del panel: ocupación de esta noche, llegadas, salidas y pendientes de pago. */
export default function Dashboard() {
  useDocumentTitle('Panel · Resumen');
  const { data, error, loading } = useLoad(() => adminApi.dashboard(), []);

  if (loading) return <Loading />;
  if (error) return <Notice errors={error} />;

  const { occupancy } = data;

  return (
    <>
      <AdminHeader title="Resumen del día">
        <span className="muted">{date(data.today, { weekday: 'long', month: 'long' })}</span>
      </AdminHeader>

      <div className="stats">
        <div className="stat">
          <BedDouble aria-hidden="true" />
          <div>
            <p className="stat__value">{occupancy.percent} %</p>
            <p className="stat__label">Ocupación esta noche ({occupancy.occupied} de {occupancy.rooms})</p>
          </div>
          <div className="meter" role="img" aria-label={`${occupancy.percent} % ocupado`}>
            <span style={{ width: `${occupancy.percent}%` }} />
          </div>
        </div>
        <div className="stat">
          <LogIn aria-hidden="true" />
          <div>
            <p className="stat__value">{data.arrivals.length}</p>
            <p className="stat__label">Llegadas hoy</p>
          </div>
        </div>
        <div className="stat">
          <LogOut aria-hidden="true" />
          <div>
            <p className="stat__value">{data.departures.length}</p>
            <p className="stat__label">Salidas hoy</p>
          </div>
        </div>
        <div className="stat">
          <Timer aria-hidden="true" />
          <div>
            <p className="stat__value">{data.pending.length}</p>
            <p className="stat__label">Pendientes de pago</p>
          </div>
        </div>
      </div>

      <div className="admin-grid">
        <DayList title="Llegadas de hoy" empty="Hoy no llega nadie." rows={data.arrivals} />
        <DayList title="Salidas de hoy" empty="Hoy no se va nadie." rows={data.departures} />
        <DayList
          title="Pendientes de pago"
          empty="No hay reservas esperando el pago."
          rows={data.pending}
          extra={(r) => <span className="muted small">Caduca {dateTime(r.expires_at)}</span>}
        />
      </div>
    </>
  );
}

function DayList({ title, empty, rows, extra }) {
  return (
    <section className="panel">
      <h2 className="h-small">{title}</h2>
      {rows.length === 0 ? (
        <p className="muted">{empty}</p>
      ) : (
        <ul className="day-list">
          {rows.map((r) => (
            <li key={r.code}>
              <Link to={`/admin/reservas/${r.code}`} className="code">{r.code}</Link>
              <span>{r.customer}</span>
              <span className="muted small">Hab. {r.rooms.join(', ')} · {r.guests} pers.</span>
              <StatusTag status={r.status} />
              {extra?.(r)}
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
