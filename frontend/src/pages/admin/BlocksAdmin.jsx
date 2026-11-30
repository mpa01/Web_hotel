import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, FieldError, fieldErrors, Notice, shortDate, StatusTag, useLoad } from './shared.jsx';

const EMPTY = { room_id: '', start_date: '', end_date: '', reason: '' };

/**
 * Bloqueos de fechas (mantenimiento, eventos…), de una habitación o de todo el hotel.
 * Si hay reservas en esas noches, se enseñan y el admin decide si bloquea igualmente.
 */
export default function BlocksAdmin() {
  useDocumentTitle('Panel · Bloqueos');
  const rooms = useLoad(() => adminApi.rooms(), []);
  const { data, error, loading, reload } = useLoad(() => adminApi.blocks(), []);
  const [form, setForm] = useState(null);
  const [affected, setAffected] = useState(null);
  const [errors, setErrors] = useState({});
  const [notice, setNotice] = useState({ errors: null, success: null });
  const [saving, setSaving] = useState(false);

  const set = (k, v) => {
    setAffected(null); // si cambian los datos, hay que volver a comprobar
    setForm((f) => ({ ...f, [k]: v }));
  };

  async function save(e, confirm = false) {
    e?.preventDefault();
    if (form.end_date < form.start_date) {
      setErrors({ end_date: 'La última noche no puede ser anterior a la primera.' });
      return;
    }
    setSaving(true);
    setErrors({});
    try {
      await adminApi.createBlock({ ...form, room_id: form.room_id ? Number(form.room_id) : null, confirm });
      setNotice({ errors: null, success: 'Fechas bloqueadas.' });
      setForm(null);
      setAffected(null);
      reload();
    } catch (err) {
      if (err.response?.status === 409) {
        setAffected(err.response.data.affected);
      } else {
        setErrors(fieldErrors(err));
        setNotice({ errors: adminErrors(err), success: null });
      }
    } finally {
      setSaving(false);
    }
  }

  async function remove(b) {
    if (!window.confirm('¿Quitar este bloqueo? Esas fechas volverán a estar disponibles.')) return;
    try {
      await adminApi.deleteBlock(b.id);
      setNotice({ errors: null, success: 'Bloqueo quitado.' });
      reload();
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  return (
    <>
      <AdminHeader title="Bloqueos de fechas">
        <button type="button" className="btn btn--primary btn--small" onClick={() => { setErrors({}); setAffected(null); setForm({ ...EMPTY }); }}>
          <Plus size={16} aria-hidden="true" /> Bloquear fechas
        </button>
      </AdminHeader>
      <Notice errors={notice.errors ?? error} success={notice.success} />

      {form && (
        <form className="panel form" onSubmit={save}>
          <h2 className="h-small">Bloquear fechas</h2>
          <div className="form-row form-row--2">
            <div className="field">
              <label htmlFor="b-room">Habitación</label>
              <select id="b-room" className="select" value={form.room_id} onChange={(e) => set('room_id', e.target.value)} aria-invalid={!!errors.room_id}>
                <option value="">Todo el hotel</option>
                {rooms.data?.map((r) => <option key={r.id} value={r.id}>{r.number} · {r.room_type_name}</option>)}
              </select>
              <FieldError message={errors.room_id} />
            </div>
            <div className="field">
              <label htmlFor="b-reason">Motivo</label>
              <input id="b-reason" className="input" required maxLength={255} placeholder="Mantenimiento, evento privado…" value={form.reason} onChange={(e) => set('reason', e.target.value)} aria-invalid={!!errors.reason} />
              <FieldError message={errors.reason} />
            </div>
            <div className="field">
              <label htmlFor="b-start">Primera noche bloqueada</label>
              <input id="b-start" className="input" type="date" required value={form.start_date} onChange={(e) => set('start_date', e.target.value)} aria-invalid={!!errors.start_date} />
              <FieldError message={errors.start_date} />
            </div>
            <div className="field">
              <label htmlFor="b-end">Última noche bloqueada</label>
              <input id="b-end" className="input" type="date" required min={form.start_date || undefined} value={form.end_date} onChange={(e) => set('end_date', e.target.value)} aria-invalid={!!errors.end_date} />
              <span className="field__hint">Se bloquean ambas noches y las de en medio.</span>
              <FieldError message={errors.end_date} />
            </div>
          </div>

          {affected && (
            <div className="alert alert--warning" role="alert">
              <div className="stack">
                <strong>Hay {affected.length} reserva(s) en esas fechas</strong>
                <ul className="day-list">
                  {affected.map((r) => (
                    <li key={r.code}>
                      <Link to={`/admin/reservas/${r.code}`} className="code">{r.code}</Link>
                      <span>{r.customer}</span>
                      <span className="small">{shortDate(r.check_in)} – {shortDate(r.check_out)} · hab. {r.rooms.join(', ')}</span>
                      <StatusTag status={r.status} />
                    </li>
                  ))}
                </ul>
                <p className="small">Si bloqueas igualmente, esas reservas siguen en pie: tendrás que gestionarlas (cambiar o cancelar) aparte.</p>
                <div className="actions actions--start">
                  <button type="button" className="btn btn--danger btn--small" disabled={saving} onClick={() => save(null, true)}>Bloquear igualmente</button>
                  <button type="button" className="btn btn--secondary btn--small" onClick={() => setAffected(null)}>Revisar</button>
                </div>
              </div>
            </div>
          )}

          {!affected && (
            <div className="actions actions--start">
              <button type="submit" className="btn btn--primary" disabled={saving}>{saving ? 'Comprobando…' : 'Bloquear'}</button>
              <button type="button" className="btn btn--secondary" onClick={() => setForm(null)}>Cancelar</button>
            </div>
          )}
        </form>
      )}

      {loading && !data && <Loading />}
      {data && (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr><th scope="col">Afecta a</th><th scope="col">Noches</th><th scope="col">Motivo</th><th scope="col">Creado por</th><th scope="col"><span className="sr-only">Acciones</span></th></tr>
            </thead>
            <tbody>
              {data.length === 0 && <tr><td colSpan={5} className="muted center">No hay bloqueos próximos.</td></tr>}
              {data.map((b) => (
                <tr key={b.id}>
                  <td>{b.whole_hotel ? <strong>Todo el hotel</strong> : `Habitación ${b.room_number}`}</td>
                  <td className="nowrap">{shortDate(b.start_date)} – {shortDate(b.end_date)}</td>
                  <td>{b.reason}</td>
                  <td className="small muted">{b.created_by ?? '—'}</td>
                  <td className="row-actions">
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(b)} aria-label="Quitar bloqueo"><Trash2 size={16} aria-hidden="true" /> Quitar</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </>
  );
}
