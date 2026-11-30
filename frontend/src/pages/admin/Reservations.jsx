import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { Search } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { AdminHeader, money, Notice, shortDate, STATUS_LABELS, StatusTag, useLoad } from './shared.jsx';

/**
 * Listado de reservas con búsqueda (código, nombre o email), filtro por estado
 * y por fechas, y paginación. Los filtros viven en la URL (?q=&status=…) para
 * que se puedan compartir o volver atrás sin perderlos.
 */
export default function Reservations() {
  useDocumentTitle('Panel · Reservas');
  const [params, setParams] = useSearchParams();
  const filters = {
    q: params.get('q') ?? '',
    status: params.get('status') ?? '',
    from: params.get('from') ?? '',
    to: params.get('to') ?? '',
    page: Number(params.get('page') ?? 1),
  };
  const [q, setQ] = useState(filters.q);

  const { data, error, loading } = useLoad(
    () => adminApi.reservations(Object.fromEntries(Object.entries(filters).filter(([, v]) => v))),
    [params.toString()],
  );

  /** Cambia un filtro y vuelve a la página 1. */
  function setFilter(key, value) {
    const next = new URLSearchParams(params);
    value ? next.set(key, value) : next.delete(key);
    if (key !== 'page') next.delete('page');
    setParams(next);
  }

  return (
    <>
      <AdminHeader title="Reservas" />

      <form className="filters" onSubmit={(e) => { e.preventDefault(); setFilter('q', q.trim()); }} role="search">
        <label className="field field--inline field--grow">
          <span>Buscar</span>
          <input className="input" type="search" placeholder="Código, nombre o email" value={q} maxLength={100} onChange={(e) => setQ(e.target.value)} />
        </label>
        <button type="submit" className="btn btn--secondary btn--small"><Search size={16} aria-hidden="true" /> Buscar</button>
        <label className="field field--inline">
          <span>Estado</span>
          <select className="select" value={filters.status} onChange={(e) => setFilter('status', e.target.value)}>
            <option value="">Todos</option>
            {Object.entries(STATUS_LABELS).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
          </select>
        </label>
        <label className="field field--inline">
          <span>Desde</span>
          <input className="input" type="date" value={filters.from} onChange={(e) => setFilter('from', e.target.value)} />
        </label>
        <label className="field field--inline">
          <span>Hasta</span>
          <input className="input" type="date" value={filters.to} onChange={(e) => setFilter('to', e.target.value)} />
        </label>
      </form>

      {error && <Notice errors={error} />}
      {loading && !data && <Loading />}
      {data && (
        <>
          <p className="muted small">{data.meta.total} reservas</p>
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr>
                  <th scope="col">Código</th>
                  <th scope="col">Cliente</th>
                  <th scope="col">Llegada</th>
                  <th scope="col">Salida</th>
                  <th scope="col">Hab.</th>
                  <th scope="col">Estado</th>
                  <th scope="col" className="num">Total</th>
                </tr>
              </thead>
              <tbody>
                {data.data.length === 0 && (
                  <tr><td colSpan={7} className="muted center">No hay reservas con esos filtros.</td></tr>
                )}
                {data.data.map((r) => (
                  <tr key={r.code}>
                    <td><Link to={`/admin/reservas/${r.code}`} className="code">{r.code}</Link></td>
                    <td>{r.customer.name}<br /><span className="muted small">{r.customer.email}</span></td>
                    <td>{shortDate(r.check_in)}</td>
                    <td>{shortDate(r.check_out)}</td>
                    <td>{r.rooms.join(', ')}</td>
                    <td><StatusTag status={r.status} expired={r.is_expired} /></td>
                    <td className="num">{money(r.total_amount)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {data.meta.last_page > 1 && (
            <nav className="pager" aria-label="Paginación">
              <button type="button" className="btn btn--secondary btn--small" disabled={filters.page <= 1} onClick={() => setFilter('page', String(filters.page - 1))}>Anterior</button>
              <span>Página {data.meta.current_page} de {data.meta.last_page}</span>
              <button type="button" className="btn btn--secondary btn--small" disabled={filters.page >= data.meta.last_page} onClick={() => setFilter('page', String(filters.page + 1))}>Siguiente</button>
            </nav>
          )}
        </>
      )}
    </>
  );
}
