import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Mail } from 'lucide-react';
import { Loading, useDocumentTitle } from '../../components/ui.jsx';
import { adminApi } from '../../api/admin.js';
import { adminErrors, AdminHeader, dateTime, Notice, useLoad } from './shared.jsx';

/**
 * Buzón de pruebas: los emails que la aplicación ha «enviado».
 * En local no salen a internet: se guardan en la tabla email_logs.
 *
 * Seguridad: el HTML del email se muestra dentro de un <iframe sandbox> sin
 * permisos (sin scripts, sin formularios, otro origen), nunca insertado en la página.
 */
export default function EmailsAdmin() {
  useDocumentTitle('Panel · Buzón de pruebas');
  const [page, setPage] = useState(1);
  const { data, error, loading } = useLoad(() => adminApi.emails({ page }), [page]);
  const [open, setOpen] = useState(null);
  const [openError, setOpenError] = useState(null);

  async function show(id) {
    setOpenError(null);
    try {
      setOpen(await adminApi.email(id));
    } catch (e) {
      setOpenError(adminErrors(e));
    }
  }

  return (
    <>
      <AdminHeader title="Buzón de pruebas" />
      <p className="muted small">Aquí llegan los emails de la web (recuperar contraseña y, desde la fase 5, confirmaciones y cancelaciones). En local no se envían de verdad.</p>
      <Notice errors={error ?? openError} />

      <div className="mail">
        <div className="mail__list">
          {loading && !data && <Loading />}
          {data?.data.length === 0 && <p className="muted">El buzón está vacío.</p>}
          <ul>
            {data?.data.map((m) => (
              <li key={m.id}>
                <button type="button" className={`mail__item ${open?.id === m.id ? 'mail__item--active' : ''}`} onClick={() => show(m.id)} aria-pressed={open?.id === m.id}>
                  <strong>{m.subject}</strong>
                  <span className="small">{m.to}</span>
                  <span className="muted small">{dateTime(m.created_at)}{m.reservation_code ? ` · ${m.reservation_code}` : ''}</span>
                </button>
              </li>
            ))}
          </ul>
          {data?.meta.last_page > 1 && (
            <nav className="pager" aria-label="Paginación">
              <button type="button" className="btn btn--secondary btn--small" disabled={page <= 1} onClick={() => setPage(page - 1)}>Anterior</button>
              <span className="small">{page} / {data.meta.last_page}</span>
              <button type="button" className="btn btn--secondary btn--small" disabled={page >= data.meta.last_page} onClick={() => setPage(page + 1)}>Siguiente</button>
            </nav>
          )}
        </div>

        <div className="mail__view panel">
          {!open ? (
            <p className="muted mail__empty"><Mail aria-hidden="true" /> Elige un email para verlo.</p>
          ) : (
            <>
              <dl className="data-list small">
                <dt>Para</dt><dd>{open.to}</dd>
                <dt>Asunto</dt><dd>{open.subject}</dd>
                <dt>Fecha</dt><dd>{dateTime(open.created_at)}</dd>
              </dl>
              {/* sandbox="" = ningún permiso: el HTML no puede ejecutar scripts ni tocar esta página. */}
              <iframe title={`Email: ${open.subject}`} className="mail__frame" sandbox="" srcDoc={open.html} />
              <p className="muted small">
                Los enlaces del email no se pueden pulsar aquí (por seguridad). Para probar el de recuperar contraseña, cópialo en la barra de direcciones o ve a <Link to="/recuperar">/recuperar</Link>.
              </p>
            </>
          )}
        </div>
      </div>
    </>
  );
}
