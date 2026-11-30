import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, money, Notice, useLoad } from './shared.jsx';

/** Listado de tipos de habitación. */
export default function RoomTypesAdmin() {
  useDocumentTitle('Panel · Tipos de habitación');
  const { data, error, loading, reload } = useLoad(() => adminApi.roomTypes(), []);
  const [actionErrors, setActionErrors] = useState(null);
  const [success, setSuccess] = useState(null);

  async function remove(type) {
    if (!window.confirm(`¿Borrar el tipo «${type.name}»? No se puede deshacer.`)) return;
    setActionErrors(null);
    try {
      await adminApi.deleteRoomType(type.id);
      setSuccess(`Tipo «${type.name}» borrado.`);
      reload();
    } catch (e) {
      setSuccess(null);
      setActionErrors(adminErrors(e));
    }
  }

  return (
    <>
      <AdminHeader title="Tipos de habitación">
        <Link to="/admin/tipos/nuevo" className="btn btn--primary btn--small"><Plus size={16} aria-hidden="true" /> Nuevo tipo</Link>
      </AdminHeader>
      <Notice errors={actionErrors ?? error} success={success} />
      {loading && !data && <Loading />}
      {data && (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th scope="col">Tipo</th>
                <th scope="col">Capacidad</th>
                <th scope="col">m²</th>
                <th scope="col" className="num">Precio base</th>
                <th scope="col">Habitaciones</th>
                <th scope="col">En la web</th>
                <th scope="col"><span className="sr-only">Acciones</span></th>
              </tr>
            </thead>
            <tbody>
              {data.map((t) => (
                <tr key={t.id}>
                  <td>
                    <div className="type-cell">
                      {t.images[0] && <img src={t.images.find((i) => i.is_cover)?.url ?? t.images[0].url} alt="" width="64" height="42" />}
                      <span><strong>{t.name}</strong><br /><span className="muted small">{t.slug}</span></span>
                    </div>
                  </td>
                  <td>{t.capacity}</td>
                  <td>{t.size_m2}</td>
                  <td className="num">{money(t.base_price)}</td>
                  <td>{t.rooms_count}</td>
                  <td>{t.is_active ? <span className="badge badge--confirmed">Activo</span> : <span className="badge">Oculto</span>}</td>
                  <td className="row-actions">
                    <Link to={`/admin/tipos/${t.id}`} className="btn btn--ghost btn--small"><Pencil size={16} aria-hidden="true" /> Editar</Link>
                    <button type="button" className="btn btn--ghost btn--small" onClick={() => remove(t)} aria-label={`Borrar ${t.name}`}>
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
