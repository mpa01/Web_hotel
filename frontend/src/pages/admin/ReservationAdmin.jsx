import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { NightlyBreakdown } from '../../components/booking.jsx';
import { adminApi } from '../../api/admin.js';
import {
  adminErrors, AdminHeader, date, dateTime, LOCALE_NAMES, money, Notice, STATUS_LABELS, StatusTag, TRANSITION_LABELS, useLoad,
} from './shared.jsx';

/**
 * Detalle de una reserva en el panel y cambio de estado.
 * Solo se ofrecen los cambios que permite ReservationStatus::allowedTransitions().
 * Al cancelar, el admin elige el reembolso: el de la política o el 100 %.
 */
export default function ReservationAdmin() {
  const { code } = useParams();
  useDocumentTitle(`Panel · ${code}`);
  const { data: r, error, loading, setData } = useLoad(() => adminApi.reservation(code), [code]);
  const [busy, setBusy] = useState(false);
  const [actionErrors, setActionErrors] = useState(null);
  const [success, setSuccess] = useState(null);
  const [cancelling, setCancelling] = useState(false);
  const [refund, setRefund] = useState('policy');

  async function change(status, extra = {}) {
    setBusy(true);
    setActionErrors(null);
    setSuccess(null);
    try {
      const updated = await adminApi.changeStatus(code, { status, ...extra });
      setData(updated);
      setCancelling(false);
      setSuccess(`Estado cambiado a «${STATUS_LABELS[updated.status].toLowerCase()}».`);
    } catch (e) {
      setActionErrors(adminErrors(e));
    } finally {
      setBusy(false);
    }
  }

  if (loading && !r) return <Loading />;
  if (error) return <Notice errors={error} />;

  const transitions = r.allowed_transitions.filter((s) => s !== 'cancelled');
  const canCancel = r.allowed_transitions.includes('cancelled');
  const chosen = r.cancellation[refund];

  return (
    <>
      <Link to="/admin/reservas" className="back-link"><ArrowLeft size={18} aria-hidden="true" /> Reservas</Link>
      <AdminHeader title={r.code}>
        <StatusTag status={r.status} expired={r.is_expired} />
      </AdminHeader>

      <Notice errors={actionErrors} success={success} />

      <div className="admin-grid admin-grid--2">
        <section className="panel">
          <h2 className="h-small">Estancia</h2>
          <dl className="data-list">
            <dt>Llegada</dt><dd>{date(r.check_in)} · desde las {r.check_in_time}</dd>
            <dt>Salida</dt><dd>{date(r.check_out)} · hasta las {r.check_out_time}</dd>
            <dt>Noches</dt><dd>{r.nights}</dd>
            <dt>Huéspedes</dt><dd>{r.guests}</dd>
            <dt>Creada</dt><dd>{dateTime(r.created_at)}</dd>
            {r.expires_at && <><dt>Retención hasta</dt><dd>{dateTime(r.expires_at)}</dd></>}
            {r.confirmed_at && <><dt>Confirmada</dt><dd>{dateTime(r.confirmed_at)}</dd></>}
            {r.cancelled_at && <><dt>Cancelada</dt><dd>{dateTime(r.cancelled_at)}</dd></>}
            {r.special_requests && <><dt>Peticiones</dt><dd className="pre-line">{r.special_requests}</dd></>}
          </dl>
        </section>

        <section className="panel">
          <h2 className="h-small">Cliente</h2>
          <dl className="data-list">
            <dt>Nombre</dt><dd>{r.user.name}</dd>
            <dt>Email</dt><dd><a href={`mailto:${r.user.email}`}>{r.user.email}</a></dd>
            <dt>Teléfono</dt><dd>{r.user.phone || '—'}</dd>
            <dt>Idioma</dt><dd>{LOCALE_NAMES[r.locale] ?? r.locale}</dd>
          </dl>
        </section>
      </div>

      <section className="panel">
        <h2 className="h-small">Habitaciones</h2>
        <ul className="summary-rooms">
          {r.rooms.map((room) => (
            <li key={room.number}>
              <div className="summary-rooms__row">
                <span><strong>{room.number}</strong> · {room.room_type.name} · {room.guests} pers.</span>
                <span>{money(room.price_total)}</span>
              </div>
              <NightlyBreakdown nightly={room.nightly} />
            </li>
          ))}
        </ul>
        <div className="amounts">
          <p className="price price--total"><span className="price__label">Total</span><span className="price__value">{money(r.total_amount)}</span></p>
          {r.status === 'cancelled' && (
            <>
              <p className="amounts__row"><span>Penalización</span><span>{money(r.penalty_amount)}</span></p>
              <p className="amounts__row"><span>Devuelto</span><span>{money(r.refunded_amount)}</span></p>
            </>
          )}
        </div>
      </section>

      <section className="panel">
        <h2 className="h-small">Pagos</h2>
        {r.payments.length === 0 ? (
          <p className="muted">Sin movimientos.</p>
        ) : (
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th scope="col">Fecha</th><th scope="col">Tipo</th><th scope="col">Tarjeta</th><th scope="col">Referencia</th><th scope="col">Resultado</th><th scope="col" className="num">Importe</th></tr></thead>
              <tbody>
                {r.payments.map((p) => (
                  <tr key={p.reference}>
                    <td>{dateTime(p.created_at)}</td>
                    <td>{p.type === 'charge' ? 'Cobro' : 'Reembolso'}</td>
                    <td>{p.card ?? '—'}</td>
                    <td className="small">{p.reference}</td>
                    <td>{p.status === 'succeeded' ? 'Correcto' : 'Rechazado'}</td>
                    <td className="num">{p.type === 'refund' ? '−' : ''}{money(p.amount)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>

      <section className="panel">
        <h2 className="h-small">Cambiar estado</h2>
        {r.allowed_transitions.length === 0 && <p className="muted">Esta reserva ya no admite cambios de estado.</p>}
        <div className="actions actions--start">
          {transitions.map((s) => (
            <button key={s} type="button" className="btn btn--secondary" disabled={busy} onClick={() => change(s)}>
              {TRANSITION_LABELS[s]}
            </button>
          ))}
          {canCancel && !cancelling && (
            <button type="button" className="btn btn--danger" disabled={busy} onClick={() => setCancelling(true)}>Cancelar reserva</button>
          )}
        </div>

        {cancelling && (
          <fieldset className="cancel-box panel">
            <legend className="h-small">¿Cuánto se devuelve?</legend>
            <label className="checkbox">
              <input type="radio" name="refund" value="policy" checked={refund === 'policy'} onChange={() => setRefund('policy')} />
              Según la política ({r.cancellation.policy.free ? 'dentro del plazo: 100 %' : 'fuera de plazo: 75 %'}) → devolver {money(r.cancellation.policy.refund)}
            </label>
            <label className="checkbox">
              <input type="radio" name="refund" value="full" checked={refund === 'full'} onChange={() => setRefund('full')} />
              Todo (cancela el hotel) → devolver {money(r.cancellation.full.refund)}
            </label>
            <p className="small muted">Penalización: {money(chosen.penalty)}</p>
            <div className="actions actions--start">
              <button type="button" className="btn btn--danger" disabled={busy} onClick={() => change('cancelled', { refund })}>
                {busy ? 'Cancelando…' : 'Confirmar cancelación'}
              </button>
              <button type="button" className="btn btn--secondary" disabled={busy} onClick={() => setCancelling(false)}>Volver</button>
            </div>
          </fieldset>
        )}
      </section>
    </>
  );
}
