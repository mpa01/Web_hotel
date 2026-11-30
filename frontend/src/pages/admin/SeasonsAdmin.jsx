import { useState } from 'react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, FieldError, fieldErrors, money, Notice, shortDate, useLoad } from './shared.jsx';

const EMPTY = { id: null, name: '', start_date: '', end_date: '', prices: {} };

/**
 * Temporadas y precios. Cada temporada es un rango de fechas (ambas incluidas)
 * con un precio por noche para cada tipo; sin precio, el tipo usa su precio base.
 * Las temporadas no pueden solaparse. Cambiar precios no afecta a reservas ya hechas.
 */
export default function SeasonsAdmin() {
  useDocumentTitle('Panel · Temporadas y precios');
  const [past, setPast] = useState(false);
  const types = useLoad(() => adminApi.roomTypes(), []);
  const { data, error, loading, reload } = useLoad(() => adminApi.seasons({ past: past ? 1 : undefined }), [past]);
  const [form, setForm] = useState(null);
  const [errors, setErrors] = useState({});
  const [notice, setNotice] = useState({ errors: null, success: null });
  const [saving, setSaving] = useState(false);

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));
  const setPrice = (typeId, v) => setForm((f) => ({ ...f, prices: { ...f.prices, [typeId]: v } }));

  /** Rellena los precios aplicando un % al precio base de cada tipo (atajo). */
  function applyPercent(percent) {
    const prices = {};
    types.data.forEach((t) => {
      prices[t.id] = ((Number(t.base_price) * (100 + percent)) / 100).toFixed(2);
    });
    set('prices', prices);
  }

  async function save(e) {
    e.preventDefault();
    if (form.end_date < form.start_date) {
      setErrors({ end_date: 'La fecha de fin no puede ser anterior a la de inicio.' });
      return;
    }
    setSaving(true);
    setErrors({});
    const prices = Object.fromEntries(Object.entries(form.prices).map(([k, v]) => [k, v === '' ? null : v]));
    try {
      const body = { name: form.name, start_date: form.start_date, end_date: form.end_date, prices };
      if (form.id) await adminApi.updateSeason(form.id, body);
      else await adminApi.createSeason(body);
      setNotice({ errors: null, success: `Temporada «${form.name}» guardada.` });
      setForm(null);
      reload();
    } catch (err) {
      setErrors(fieldErrors(err));
      setNotice({ errors: adminErrors(err), success: null });
    } finally {
      setSaving(false);
    }
  }

  async function remove(s) {
    if (!window.confirm(`¿Borrar la temporada «${s.name}»? Las noches pasarán a usar el precio base.`)) return;
    try {
      await adminApi.deleteSeason(s.id);
      setNotice({ errors: null, success: `Temporada «${s.name}» borrada.` });
      reload();
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  return (
    <>
      <AdminHeader title="Temporadas y precios">
        <button type="button" className="btn btn--primary btn--small" onClick={() => { setErrors({}); setForm({ ...EMPTY }); }}>
          <Plus size={16} aria-hidden="true" /> Nueva temporada
        </button>
      </AdminHeader>
      <p className="muted small">Las noches que no caen en ninguna temporada usan el precio base de cada tipo. Los precios ya reservados no cambian.</p>
      <Notice errors={notice.errors ?? error ?? types.error} success={notice.success} />

      {form && types.data && (
        <form className="panel form" onSubmit={save}>
          <h2 className="h-small">{form.id ? `Editar «${form.name}»` : 'Nueva temporada'}</h2>
          <div className="form-row form-row--3">
            <div className="field">
              <label htmlFor="s-name">Nombre</label>
              <input id="s-name" className="input" required maxLength={60} value={form.name} onChange={(e) => set('name', e.target.value)} aria-invalid={!!errors.name} />
              <FieldError message={errors.name} />
            </div>
            <div className="field">
              <label htmlFor="s-start">Primera noche</label>
              <input id="s-start" className="input" type="date" required value={form.start_date} onChange={(e) => set('start_date', e.target.value)} aria-invalid={!!errors.start_date} />
              <FieldError message={errors.start_date} />
            </div>
            <div className="field">
              <label htmlFor="s-end">Última noche</label>
              <input id="s-end" className="input" type="date" required min={form.start_date || undefined} value={form.end_date} onChange={(e) => set('end_date', e.target.value)} aria-invalid={!!errors.end_date} />
              <FieldError message={errors.end_date} />
            </div>
          </div>

          <fieldset className="field">
            <legend>Precio por noche de cada tipo (€, vacío = precio base)</legend>
            <div className="actions actions--start small">
              <span className="muted">Rellenar con:</span>
              {[-20, -10, 10, 20, 35].map((p) => (
                <button key={p} type="button" className="btn btn--ghost btn--small" onClick={() => applyPercent(p)}>{p > 0 ? '+' : ''}{p} %</button>
              ))}
            </div>
            <div className="form-row form-row--3">
              {types.data.map((t) => (
                <div key={t.id} className="field">
                  <label htmlFor={`price-${t.id}`}>{t.name} <span className="muted small">(base {money(t.base_price)})</span></label>
                  <input id={`price-${t.id}`} className="input" type="number" min="1" max="99999" step="0.01" value={form.prices[t.id] ?? ''} onChange={(e) => setPrice(t.id, e.target.value)} aria-invalid={!!errors[`prices.${t.id}`]} />
                  <FieldError message={errors[`prices.${t.id}`]} />
                </div>
              ))}
            </div>
          </fieldset>

          <div className="actions actions--start">
            <button type="submit" className="btn btn--primary" disabled={saving}>{saving ? 'Guardando…' : 'Guardar'}</button>
            <button type="button" className="btn btn--secondary" onClick={() => setForm(null)}>Cancelar</button>
          </div>
        </form>
      )}

      <label className="checkbox">
        <input type="checkbox" checked={past} onChange={(e) => setPast(e.target.checked)} /> Mostrar también las temporadas pasadas
      </label>

      {loading && !data && <Loading />}
      {data && types.data && (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th scope="col">Temporada</th>
                <th scope="col">Fechas</th>
                {types.data.map((t) => <th key={t.id} scope="col" className="num">{t.name}</th>)}
                <th scope="col"><span className="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody>
              {data.length === 0 && <tr><td colSpan={types.data.length + 3} className="muted center">No hay temporadas.</td></tr>}
              {data.map((s) => (
                <tr key={s.id}>
                  <td><strong>{s.name}</strong></td>
                  <td className="nowrap">{shortDate(s.start_date)} – {shortDate(s.end_date)}</td>
                  {types.data.map((t) => (
                    <td key={t.id} className="num">{s.prices[t.id] ? money(s.prices[t.id]) : <span className="muted">base</span>}</td>
                  ))}
                  <td className="row-actions">
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => { setErrors({}); setForm({ ...s, prices: { ...s.prices } }); window.scrollTo({ top: 0, behavior: 'smooth' }); }}>
                      <Pencil size={16} aria-hidden="true" /> Editar
                    </button>
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(s)} aria-label={`Borrar ${s.name}`}><Trash2 size={16} aria-hidden="true" /></button>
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
