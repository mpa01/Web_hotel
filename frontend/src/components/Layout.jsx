import { useEffect } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import Header from './Header.jsx';
import Footer from './Footer.jsx';
import { Loading } from './ui.jsx';
import { useAuth } from '../context/AuthContext.jsx';

/** Estructura común de todas las páginas: enlace «saltar al contenido», cabecera, contenido y pie. */
export default function Layout() {
  const { t } = useTranslation();
  const { pathname } = useLocation();

  // Cada página nueva empieza arriba del todo.
  // (Con llaves: en los navegadores recientes scrollTo devuelve una promesa y
  // React confundiría ese valor con una función de limpieza.)
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' }); // sin animación al cambiar de página
  }, [pathname]);

  return (
    <>
      <a href="#main" className="skip-link">{t('nav.skip')}</a>
      <Header />
      <main id="main" tabIndex={-1}>
        <Outlet />
      </main>
      <Footer />
    </>
  );
}

/**
 * Páginas que exigen sesión. Sin sesión, lleva a «Entrar» y, después del
 * login, vuelve a la página que se quería ver (?volver=…).
 */
export function RequireAuth({ children }) {
  const { user, loading } = useAuth();
  const location = useLocation();

  if (loading) return <Loading />;
  if (!user) {
    const back = encodeURIComponent(location.pathname + location.search);
    return <Navigate to={`/entrar?volver=${back}`} replace />;
  }
  return children;
}
