import { useEffect } from 'react';
import { Link, Navigate, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import {
  BedDouble,
  CalendarDays,
  CalendarOff,
  ClipboardList,
  DoorOpen,
  ExternalLink,
  LayoutDashboard,
  LogOut,
  Mail,
  Sparkles,
  Tags,
} from 'lucide-react';
import { Loading } from '../../components/ui.jsx';
import { useAuth } from '../../context/AuthContext.jsx';

/** Secciones del panel (menú lateral). */
const SECTIONS = [
  { to: '/admin', label: 'Resumen', icon: LayoutDashboard, end: true },
  { to: '/admin/calendario', label: 'Calendario', icon: CalendarDays },
  { to: '/admin/reservas', label: 'Reservas', icon: ClipboardList },
  { to: '/admin/tipos', label: 'Tipos de habitación', icon: BedDouble },
  { to: '/admin/habitaciones', label: 'Habitaciones', icon: DoorOpen },
  { to: '/admin/servicios', label: 'Servicios', icon: Sparkles },
  { to: '/admin/temporadas', label: 'Temporadas y precios', icon: Tags },
  { to: '/admin/bloqueos', label: 'Bloqueos', icon: CalendarOff },
  { to: '/admin/buzon', label: 'Buzón de pruebas', icon: Mail },
];

/**
 * Estructura del panel de administración: barra superior, menú lateral
 * (en móvil, una fila desplazable) y la sección elegida.
 * Solo pueden entrar administradores; el servidor también lo comprueba
 * en cada petición (middleware EnsureAdmin).
 */
export default function AdminLayout() {
  const { user, loading, logout } = useAuth();
  const location = useLocation();
  const navigate = useNavigate();

  useEffect(() => {
    document.documentElement.lang = 'es';
    window.scrollTo({ top: 0, behavior: 'instant' });
  }, [location.pathname]);

  if (loading) return <Loading label="Cargando…" />;
  if (!user) return <Navigate to={`/entrar?volver=${encodeURIComponent(location.pathname)}`} replace />;
  if (!user.is_admin) return <Navigate to="/" replace />;

  async function handleLogout() {
    await logout();
    navigate('/');
  }

  return (
    <div className="admin">
      <a href="#admin-main" className="skip-link">Saltar al contenido</a>
      <header className="admin-top">
        <Link to="/admin" className="logo">
          <img src="/favicon.svg" alt="" width="28" height="28" />
          <span>AI Hotels <span className="admin-top__tag">Panel</span></span>
        </Link>
        <div className="admin-top__actions">
          <Link to="/" className="btn btn--ghost btn--small">
            <ExternalLink size={16} aria-hidden="true" /> Ver la web
          </Link>
          <span className="admin-top__user muted small">{user.name}</span>
          <button type="button" className="btn btn--ghost btn--small" onClick={handleLogout}>
            <LogOut size={16} aria-hidden="true" /> Salir
          </button>
        </div>
      </header>

      <div className="admin-body">
        <nav className="admin-nav" aria-label="Secciones del panel">
          {SECTIONS.map(({ to, label, icon: Icon, end }) => (
            <NavLink key={to} to={to} end={end} className="admin-nav__link">
              <Icon size={18} aria-hidden="true" /> <span>{label}</span>
            </NavLink>
          ))}
        </nav>
        <main id="admin-main" className="admin-main" tabIndex={-1}>
          <Outlet />
        </main>
      </div>
    </div>
  );
}
