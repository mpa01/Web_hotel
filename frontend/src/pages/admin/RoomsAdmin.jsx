import { useState } from 'react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, FieldError, fieldErrors, Notice, useLoad } from './shared.jsx';

const EMPTY = { id: null, room_type_id: '', number: '', floor: 1, notes: '', is_active: true };

/**
 * Habitaciones físicas: listado filtrable por tipo y formulario para crear o editar.
 * Una habitación con reservas no se puede borrar: se desactiva.
 */
export default function RoomsAdmin() {
  useDocumentTitle('Panel · Habitaciones');
  const [typeId, setTypeId] = useState('');
  const types = useLoad(() => adminApi.roomTypes(), []);
  const { data, error, loading, reload } = useLoad(() => adminApi.rooms({ room_type_id: typeId || undefined }), [typeId]);
  const [form, setForm] = useState(null);
  const [errors, setErrors] = useState({});
  const [notice, setNotice] = useState({ errors: null, success: null });
  const [saving, setSaving] = useState(false);

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));

  async function save(e) {
    e.preventDefault();
    setSaving(true);
    setErrors({});
    const body = { ...form, room_type_id: Number(form.room_type_id), floor: Number(form.floor), notes: form.notes || null };
    try {
      if (form.id) await adminApi.updateRoom(form.id, body);
      else await adminApi.createRoom(body);
      setNotice({ errors: null, success: `Habitación ${form.number} guardada.` });
      setForm(null);
      reload();
    } catch (err) {
      setErrors(fieldErrors(err));
      setNotice({ errors: adminErrors(err), success: null });
    } finally {
      setSaving(false);
    }
  }

  async function remove(room) {
    if (!window.confirm(`¿Borrar la habitación ${room.number}?`)) return;
    try {
      await adminApi.deleteRoom(room.id);
      setNotice({ errors: null, success: `Habitación ${room.number} borrada.` });
      reload();
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  async function toggle(room) {
    try {
      await adminApi.updateRoom(room.id, { ...room, is_active: !room.is_active });
      reload();
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  return (
    <>
      <AdminHeader title="Habitaciones">
        <button type="button" className="btn btn--primary btn--small" onClick={() => { setErrors({}); setForm({ ...EMPTY, room_type_id: types.data?.[0]?.id ?? '' }); }}>
          <Plus size={16} aria-hidden="true" /> Nueva habitación
        </button>
      </AdminHeader>
      <Notice errors={notice.errors ?? error} success={notice.success} />

      {form && (
        <form className="panel form" onSubmit={save}>
          <h2 className="h-small">{form.id ? `Editar habitación ${form.number}` : 'Nueva habitación'}</h2>
          <div className="form-row form-row--3">
            <div className="field">
              <label htmlFor="room-number">Número</label>
              <input id="room-number" className="input" required maxLength={10} pattern="[A-Za-z0-9\-]+" value={form.number} onChange={(e) => set('number', e.target.value)} aria-invalid={!!errors.number} />
              <FieldError message={errors.number} />
            </div>
            <div className="field">
              <label htmlFor="room-floor">Planta</label>
              <input id="room-floor" className="input" type="number" required min="0" max="99" value={form.floor} onChange={(e) => set('floor', e.target.value)} aria-invalid={!!errors.floor} />
              <FieldError message={errors.floor} />
            </div>
            <div className="field">
              <label htmlFor="room-type">Tipo</label>
              <select id="room-type" className="select" required value={form.room_type_id} onChange={(e) => set('room_type_id', e.target.value)} aria-invalid={!!errors.room_type_id}>
                {types.data?.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
              </select>
              <FieldError message={errors.room_type_id} />
            </div>
          </div>
          <div className="field">
            <label htmlFor="room-notes">Notas (las ve el cliente al elegir habitación)</label>
            <input id="room-notes" className="input" maxLength={255} value={form.notes ?? ''} onChange={(e) => set('notes', e.target.value)} aria-invalid={!!errors.notes} />
            <FieldError message={errors.notes} />
          </div>
          <label className="checkbox">
            <input type="checkbox" checked={form.is_active} onChange={(e) => set('is_active', e.target.checked)} /> Activa (se puede reservar)
          </label>
          <div className="actions actions--start">
            <button type="submit" className="btn btn--primary" disabled={saving}>{saving ? 'Guardando…' : 'Guardar'}</button>
            <button type="button" className="btn btn--secondary" onClick={() => setForm(null)}>Cancelar</button>
          </div>
        </form>
      )}

      <div className="filters">
        <label className="field field--inline">
          <span>Tipo</span>
          <select className="select" value={typeId} onChange={(e) => setTypeId(e.target.value)}>
            <option value="">Todos</option>
            {types.data?.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
          </select>
        </label>
        {data && <span className="muted small">{data.length} habitaciones</span>}
      </div>

      {loading && !data && <Loading />}
      {data && (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th scope="col">Nº</th><th scope="col">Planta</th><th scope="col">Tipo</th><th scope="col">Notas</th>
                <th scope="col">Reservas</th><th scope="col">Estado</th><th scope="col"><span className="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody>
              {data.map((room) => (
                <tr key={room.id} className={room.is_active ? '' : 'row--off'}>
                  <td><strong>{room.number}</strong></td>
                  <td>{room.floor}</td>
                  <td>{room.room_type_name}</td>
                  <td className="small">{room.notes}</td>
                  <td>{room.reservations_count}</td>
                  <td>
                    <button type="button" className={`badge badge--button ${room.is_active ? 'badge--confirmed' : ''}`} onClick={() => toggle(room)} title="Cambiar">
                      {room.is_active ? 'Activa' : 'Inactiva'}
                    </button>
                  </td>
                  <td className="row-actions">
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => { setErrors({}); setForm({ ...room, notes: room.notes ?? '' }); window.scrollTo({ top: 0, behavior: 'smooth' }); }}>
                      <Pencil size={16} aria-hidden="true" /> Editar
                    </button>
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(room)} aria-label={`Borrar habitación ${room.number}`}>
                      <Trash2 size={16} aria-hidden="true" />
                    </button>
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
