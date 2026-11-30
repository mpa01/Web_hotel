import { useState } from 'react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import AmenityIcon from '../../components/AmenityIcon.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, FieldError, fieldErrors, LOCALE_NAMES, LOCALES, Notice, useLoad } from './shared.jsx';

const EMPTY = { id: null, code: '', icon: 'wifi', translations: { es: { name: '' }, en: { name: '' }, de: { name: '' } } };

/** Servicios (wifi, desayuno…) con su nombre en los 3 idiomas y su icono. */
export default function AmenitiesAdmin() {
  useDocumentTitle('Panel · Servicios');
  const { data, error, loading, reload } = useLoad(() => adminApi.amenities(), []);
  const [form, setForm] = useState(null);
  const [errors, setErrors] = useState({});
  const [notice, setNotice] = useState({ errors: null, success: null });
  const [saving, setSaving] = useState(false);

  const setName = (l, v) => setForm((f) => ({ ...f, translations: { ...f.translations, [l]: { name: v } } }));

  async function save(e) {
    e.preventDefault();
    setSaving(true);
    setErrors({});
    try {
      if (form.id) await adminApi.updateAmenity(form.id, form);
      else await adminApi.createAmenity(form);
      setNotice({ errors: null, success: 'Servicio guardado.' });
      setForm(null);
      reload();
    } catch (err) {
      setErrors(fieldErrors(err));
      setNotice({ errors: adminErrors(err), success: null });
    } finally {
      setSaving(false);
    }
  }

  async function remove(a) {
    const where = a.room_types_count ? ` Se quitará de ${a.room_types_count} tipo(s) de habitación.` : '';
    if (!window.confirm(`¿Borrar el servicio «${a.name}»?${where}`)) return;
    try {
      await adminApi.deleteAmenity(a.id);
      setNotice({ errors: null, success: `Servicio «${a.name}» borrado.` });
      reload();
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  return (
    <>
      <AdminHeader title="Servicios">
        <button type="button" className="btn btn--primary btn--small" onClick={() => { setErrors({}); setForm(structuredClone(EMPTY)); }}>
          <Plus size={16} aria-hidden="true" /> Nuevo servicio
        </button>
      </AdminHeader>
      <Notice errors={notice.errors ?? error} success={notice.success} />

      {form && data && (
        <form className="panel form" onSubmit={save}>
          <h2 className="h-small">{form.id ? 'Editar servicio' : 'Nuevo servicio'}</h2>
          <div className="form-row form-row--2">
            <div className="field">
              <label htmlFor="am-code">Código interno</label>
              <input id="am-code" className="input" required maxLength={50} pattern="[a-z0-9_]+" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} aria-invalid={!!errors.code} />
              <span className="field__hint">Minúsculas, números y guion bajo (p. ej. «late_checkout»).</span>
              <FieldError message={errors.code} />
            </div>
            <fieldset className="field">
              <legend>Icono</legend>
              <div className="icon-picker">
                {data.icons.map((icon) => (
                  <label key={icon} className={`icon-picker__item ${form.icon === icon ? 'icon-picker__item--active' : ''}`} title={icon}>
                    <input type="radio" name="icon" value={icon} checked={form.icon === icon} onChange={() => setForm({ ...form, icon })} className="sr-only" />
                    <AmenityIcon icon={icon} size={20} />
                    <span className="sr-only">{icon}</span>
                  </label>
                ))}
              </div>
              <FieldError message={errors.icon} />
            </fieldset>
          </div>
          <div className="form-row form-row--3">
            {LOCALES.map((l) => (
              <div key={l} className="field">
                <label htmlFor={`am-${l}`}>Nombre ({LOCALE_NAMES[l].toLowerCase()})</label>
                <input id={`am-${l}`} className="input" required maxLength={100} value={form.translations[l]?.name ?? ''} onChange={(e) => setName(l, e.target.value)} aria-invalid={!!errors[`translations.${l}.name`]} />
                <FieldError message={errors[`translations.${l}.name`]} />
              </div>
            ))}
          </div>
          <div className="actions actions--start">
            <button type="submit" className="btn btn--primary" disabled={saving}>{saving ? 'Guardando…' : 'Guardar'}</button>
            <button type="button" className="btn btn--secondary" onClick={() => setForm(null)}>Cancelar</button>
          </div>
        </form>
      )}

      {loading && !data && <Loading />}
      {data && (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr><th scope="col">Servicio</th><th scope="col">Inglés</th><th scope="col">Alemán</th><th scope="col">Tipos</th><th scope="col"><span className="sr-only">Acciones</span></th></tr>
            </thead>
            <tbody>
              {data.amenities.map((a) => (
                <tr key={a.id}>
                  <td><span className="inline-icon"><AmenityIcon icon={a.icon} /> <strong>{a.name}</strong></span><br /><span className="muted small">{a.code}</span></td>
                  <td>{a.translations.en?.name}</td>
                  <td>{a.translations.de?.name}</td>
                  <td>{a.room_types_count}</td>
                  <td className="row-actions">
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => { setErrors({}); setForm({ id: a.id, code: a.code, icon: a.icon, translations: { ...EMPTY.translations, ...a.translations } }); window.scrollTo({ top: 0, behavior: 'smooth' }); }}>
                      <Pencil size={16} aria-hidden="true" /> Editar
                    </button>
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(a)} aria-label={`Borrar ${a.name}`}><Trash2 size={16} aria-hidden="true" /></button>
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
