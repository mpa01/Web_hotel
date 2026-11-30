import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, ImagePlus, Star, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import AmenityIcon from '../../components/AmenityIcon.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, FieldError, fieldErrors, LOCALE_NAMES, LOCALES, Notice } from './shared.jsx';

const EMPTY_TEXT = { name: '', short_description: '', description: '', bed_description: '' };
const EMPTY = {
  slug: '', capacity: 2, size_m2: 20, base_price: '', is_active: true, sort_order: 0, amenity_ids: [],
  translations: { es: { ...EMPTY_TEXT }, en: { ...EMPTY_TEXT }, de: { ...EMPTY_TEXT } },
};

const MAX_MB = 4;

/**
 * Crear o editar un tipo de habitación: datos, textos en los 3 idiomas (pestañas),
 * servicios incluidos y fotos (las fotos solo al editar, cuando el tipo ya existe).
 */
export default function RoomTypeForm() {
  const { id } = useParams();
  const isNew = id === 'nuevo';
  const navigate = useNavigate();
  useDocumentTitle(isNew ? 'Panel · Nuevo tipo' : 'Panel · Editar tipo');

  const [form, setForm] = useState(EMPTY);
  const [images, setImages] = useState([]);
  const [amenities, setAmenities] = useState([]);
  const [tab, setTab] = useState('es');
  const [loading, setLoading] = useState(!isNew);
  const [saving, setSaving] = useState(false);
  const [errors, setErrors] = useState({});
  const [notice, setNotice] = useState({ errors: null, success: null });

  useEffect(() => {
    adminApi.amenities().then((d) => setAmenities(d.amenities)).catch(() => {});
    if (isNew) return;
    adminApi
      .roomType(id)
      .then((t) => {
        setForm({
          slug: t.slug, capacity: t.capacity, size_m2: t.size_m2, base_price: t.base_price,
          is_active: t.is_active, sort_order: t.sort_order, amenity_ids: t.amenity_ids,
          translations: { ...EMPTY.translations, ...t.translations },
        });
        setImages(t.images);
      })
      .catch((e) => setNotice({ errors: adminErrors(e), success: null }))
      .finally(() => setLoading(false));
  }, [id, isNew]);

  const set = (key, value) => setForm((f) => ({ ...f, [key]: value }));
  const setText = (locale, key, value) =>
    setForm((f) => ({ ...f, translations: { ...f.translations, [locale]: { ...f.translations[locale], [key]: value } } }));
  const toggleAmenity = (amenityId) =>
    set('amenity_ids', form.amenity_ids.includes(amenityId) ? form.amenity_ids.filter((x) => x !== amenityId) : [...form.amenity_ids, amenityId]);

  /**
   * Validación en el cliente (las mismas reglas que RoomTypeRequest en el servidor).
   * Se hace en JavaScript y no con «required» del navegador, porque los campos
   * de las pestañas ocultas no se podrían señalar.
   */
  function validate() {
    const e = {};
    if (!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(form.slug)) e.slug = 'Solo minúsculas, números y guiones (p. ej. suite-mar).';
    const num = (v, min, max) => v !== '' && Number(v) >= min && Number(v) <= max;
    if (!num(form.base_price, 1, 99999)) e.base_price = 'Escribe un precio entre 1 y 99.999 €.';
    if (!num(form.capacity, 1, 10) || !Number.isInteger(Number(form.capacity))) e.capacity = 'Entre 1 y 10 personas.';
    if (!num(form.size_m2, 5, 500)) e.size_m2 = 'Entre 5 y 500 m².';
    const limits = { name: 100, bed_description: 100, short_description: 255, description: 3000 };
    for (const l of LOCALES) {
      for (const [key, max] of Object.entries(limits)) {
        const value = form.translations[l][key]?.trim() ?? '';
        if (!value) e[`translations.${l}.${key}`] = 'Este campo es obligatorio.';
        else if (value.length > max) e[`translations.${l}.${key}`] = `Como máximo ${max} caracteres.`;
      }
    }
    return e;
  }

  async function submit(e) {
    e.preventDefault();
    setNotice({ errors: null, success: null });
    const clientErrors = validate();
    if (Object.keys(clientErrors).length) {
      setErrors(clientErrors);
      setNotice({ errors: ['Revisa los campos marcados.'], success: null });
      const locale = LOCALES.find((l) => Object.keys(clientErrors).some((k) => k.startsWith(`translations.${l}.`)));
      if (locale && !Object.keys(clientErrors).some((k) => k.startsWith(`translations.${tab}.`))) setTab(locale);
      return;
    }
    setSaving(true);
    setErrors({});
    const body = { ...form, capacity: Number(form.capacity), size_m2: Number(form.size_m2), sort_order: Number(form.sort_order) };
    try {
      if (isNew) {
        const created = await adminApi.createRoomType(body);
        navigate(`/admin/tipos/${created.id}`, { replace: true });
      } else {
        await adminApi.updateRoomType(id, body);
        setNotice({ errors: null, success: 'Cambios guardados.' });
      }
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(fe);
      setNotice({ errors: adminErrors(err), success: null });
      // Si el error está en otro idioma, se abre esa pestaña.
      const locale = LOCALES.find((l) => Object.keys(fe).some((k) => k.startsWith(`translations.${l}.`)));
      if (locale) setTab(locale);
    } finally {
      setSaving(false);
    }
  }

  if (loading) return <Loading />;

  const err = (key) => errors[key];
  const aria = (key) => ({ 'aria-invalid': err(key) ? 'true' : 'false', 'aria-describedby': err(key) ? `${key}-error` : undefined });

  return (
    <>
      <Link to="/admin/tipos" className="back-link"><ArrowLeft size={18} aria-hidden="true" /> Tipos de habitación</Link>
      <AdminHeader title={isNew ? 'Nuevo tipo de habitación' : form.translations.es.name || 'Editar tipo'} />
      <Notice errors={notice.errors} success={notice.success} />

      <form className="stack" onSubmit={submit} noValidate>
        <section className="panel form">
          <h2 className="h-small">Datos</h2>
          <div className="form-row form-row--3">
            <div className="field">
              <label htmlFor="slug">Identificador (slug)</label>
              <input id="slug" className="input" required maxLength={60} pattern="[a-z0-9]+(-[a-z0-9]+)*" value={form.slug} onChange={(e) => set('slug', e.target.value)} {...aria('slug')} />
              <span className="field__hint">En la URL: /habitaciones/{form.slug || 'mi-tipo'}. Minúsculas, números y guiones.</span>
              <FieldError id="slug-error" message={err('slug')} />
            </div>
            <div className="field">
              <label htmlFor="base_price">Precio base por noche (€, IVA incl.)</label>
              <input id="base_price" className="input" type="number" required min="1" max="99999" step="0.01" value={form.base_price} onChange={(e) => set('base_price', e.target.value)} {...aria('base_price')} />
              <span className="field__hint">Fuera de temporada.</span>
              <FieldError id="base_price-error" message={err('base_price')} />
            </div>
            <div className="field">
              <label htmlFor="capacity">Capacidad (personas)</label>
              <input id="capacity" className="input" type="number" required min="1" max="10" value={form.capacity} onChange={(e) => set('capacity', e.target.value)} {...aria('capacity')} />
              <FieldError id="capacity-error" message={err('capacity')} />
            </div>
            <div className="field">
              <label htmlFor="size_m2">Tamaño (m²)</label>
              <input id="size_m2" className="input" type="number" required min="5" max="500" value={form.size_m2} onChange={(e) => set('size_m2', e.target.value)} {...aria('size_m2')} />
              <FieldError id="size_m2-error" message={err('size_m2')} />
            </div>
            <div className="field">
              <label htmlFor="sort_order">Orden en la web</label>
              <input id="sort_order" className="input" type="number" min="0" max="999" value={form.sort_order} onChange={(e) => set('sort_order', e.target.value)} {...aria('sort_order')} />
              <FieldError id="sort_order-error" message={err('sort_order')} />
            </div>
            <label className="checkbox field--end">
              <input type="checkbox" checked={form.is_active} onChange={(e) => set('is_active', e.target.checked)} />
              Visible en la web
            </label>
          </div>
        </section>

        <section className="panel form">
          <h2 className="h-small">Textos para los clientes</h2>
          <div className="tabs" role="tablist" aria-label="Idioma de los textos">
            {LOCALES.map((l) => {
              const hasError = Object.keys(errors).some((k) => k.startsWith(`translations.${l}.`));
              return (
                <button
                  key={l} type="button" role="tab" id={`tab-${l}`} aria-selected={tab === l} aria-controls={`panel-${l}`}
                  className={`tabs__tab ${hasError ? 'tabs__tab--error' : ''}`} onClick={() => setTab(l)}
                >
                  {LOCALE_NAMES[l]}{hasError ? ' ⚠' : ''}
                </button>
              );
            })}
          </div>
          {LOCALES.map((l) => (
            <div key={l} id={`panel-${l}`} role="tabpanel" aria-labelledby={`tab-${l}`} hidden={tab !== l} className="form">
              <div className="form-row form-row--2">
                <TextField id={`${l}-name`} label="Nombre" max={100} value={form.translations[l].name} onChange={(v) => setText(l, 'name', v)} error={err(`translations.${l}.name`)} />
                <TextField id={`${l}-bed`} label="Cama" max={100} value={form.translations[l].bed_description} onChange={(v) => setText(l, 'bed_description', v)} error={err(`translations.${l}.bed_description`)} />
              </div>
              <TextField id={`${l}-short`} label="Descripción corta" max={255} value={form.translations[l].short_description} onChange={(v) => setText(l, 'short_description', v)} error={err(`translations.${l}.short_description`)} />
              <TextField id={`${l}-desc`} label="Descripción" max={3000} multiline value={form.translations[l].description} onChange={(v) => setText(l, 'description', v)} error={err(`translations.${l}.description`)} />
            </div>
          ))}
        </section>

        <section className="panel">
          <fieldset className="amenity-picker">
            <legend className="h-small">Servicios incluidos</legend>
            {amenities.map((a) => (
              <label key={a.id} className="checkbox">
                <input type="checkbox" checked={form.amenity_ids.includes(a.id)} onChange={() => toggleAmenity(a.id)} />
                <AmenityIcon icon={a.icon} size={16} /> {a.name}
              </label>
            ))}
          </fieldset>
        </section>

        <div className="actions actions--start">
          <button type="submit" className="btn btn--primary" disabled={saving}>{saving ? 'Guardando…' : isNew ? 'Crear tipo' : 'Guardar cambios'}</button>
          <Link to="/admin/tipos" className="btn btn--secondary">Volver</Link>
        </div>
      </form>

      {!isNew && <ImageManager typeId={id} images={images} setImages={setImages} />}
      {isNew && <p className="muted small">Podrás subir fotos después de crear el tipo.</p>}
    </>
  );
}

function TextField({ id, label, value, onChange, error, max, multiline }) {
  const props = {
    id, className: multiline ? 'textarea' : 'input', required: true, maxLength: max, value,
    onChange: (e) => onChange(e.target.value),
    'aria-invalid': error ? 'true' : 'false', 'aria-describedby': error ? `${id}-error` : undefined,
  };
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      {multiline ? <textarea rows={5} {...props} /> : <input {...props} />}
      <FieldError id={`${id}-error`} message={error} />
    </div>
  );
}

/** Fotos del tipo: subir (JPG, PNG o WebP de hasta 4 MB), elegir portada y borrar. */
function ImageManager({ typeId, images, setImages }) {
  const input = useRef(null);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState({ errors: null, success: null });

  async function upload(e) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file) return;
    // Comprobación en el cliente (el servidor vuelve a validarlo todo).
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      setNotice({ errors: ['Solo se admiten imágenes JPG, PNG o WebP.'], success: null });
      return;
    }
    if (file.size > MAX_MB * 1024 * 1024) {
      setNotice({ errors: [`La imagen pesa más de ${MAX_MB} MB.`], success: null });
      return;
    }
    setBusy(true);
    setNotice({ errors: null, success: null });
    try {
      const img = await adminApi.uploadImage(typeId, file);
      setImages((list) => [...list.map((i) => (img.is_cover ? { ...i, is_cover: false } : i)), img]);
      setNotice({ errors: null, success: 'Foto subida.' });
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    } finally {
      setBusy(false);
    }
  }

  async function makeCover(img) {
    try {
      await adminApi.setCover(img.id);
      setImages((list) => list.map((i) => ({ ...i, is_cover: i.id === img.id })));
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  async function remove(img) {
    if (!window.confirm('¿Borrar esta imagen?')) return;
    try {
      await adminApi.deleteImage(img.id);
      setImages((list) => {
        const rest = list.filter((i) => i.id !== img.id);
        if (img.is_cover && rest.length && !rest.some((i) => i.is_cover)) rest[0] = { ...rest[0], is_cover: true };
        return rest;
      });
    } catch (err) {
      setNotice({ errors: adminErrors(err), success: null });
    }
  }

  return (
    <section className="panel stack">
      <h2 className="h-small">Fotos</h2>
      <Notice errors={notice.errors} success={notice.success} />
      <ul className="image-grid">
        {images.map((img) => (
          <li key={img.id} className={img.is_cover ? 'image-grid__item--cover' : ''}>
            <img src={img.url} alt="" width="240" height="160" />
            <div className="image-grid__actions">
              {img.is_cover ? (
                <span className="badge badge--confirmed"><Star size={14} aria-hidden="true" /> Portada</span>
              ) : (
                <button type="button" className="btn btn--ghost btn--small" onClick={() => makeCover(img)}>Hacer portada</button>
              )}
              <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(img)} aria-label="Borrar imagen">
                <Trash2 size={16} aria-hidden="true" />
              </button>
            </div>
            {!img.uploaded && <span className="muted small">Ilustración incluida</span>}
          </li>
        ))}
      </ul>
      <div>
        <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" id="image-upload" onChange={upload} />
        <label htmlFor="image-upload" className="btn btn--secondary" aria-disabled={busy}>
          <ImagePlus size={18} aria-hidden="true" /> {busy ? 'Subiendo…' : 'Subir foto'}
        </label>
        <p className="field__hint">JPG, PNG o WebP · máximo {MAX_MB} MB · al menos 600 × 400 px.</p>
      </div>
    </section>
  );
}
