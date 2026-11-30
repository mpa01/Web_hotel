import { useEffect, useState } from 'react';
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { CalendarCheck, LayoutDashboard, LogOut, Menu, UserRound, X } from 'lucide-react';
import { useAuth } from '../context/AuthContext.jsx';
import { LANGUAGES } from '../i18n/index.js';

/**
 * Cabecera: logo, navegación, selector de idioma y cuenta.
 * En móvil la navegación se abre con el botón de menú.
 */
export default function Header() {
  const { t, i18n } = useTranslation();
  const { user, logout, setLanguage } = useAuth();
  const [open, setOpen] = useState(false);
  const location = useLocation();
  const navigate = useNavigate();

  // Cierra el menú móvil al cambiar de página.
  useEffect(() => {
    setOpen(false);
  }, [location.pathname]);

  async function handleLogout() {
    await logout();
    navigate('/');
  }

  return (
    <header className="header">
      <div className="container header__inner">
        <Link to="/" className="logo" aria-label={t('nav.home')}>
          <img src="/favicon.svg" alt="" width="32" height="32" />
          <span>AI Hotels</span>
        </Link>

        <button
          type="button"
          className="header__toggle"
          aria-expanded={open}
          aria-controls="main-nav"
          onClick={() => setOpen((o) => !o)}
        >
          {open ? <X aria-hidden="true" /> : <Menu aria-hidden="true" />}
          <span className="sr-only">{t('nav.menu')}</span>
        </button>

        <nav id="main-nav" className={`nav ${open ? 'nav--open' : ''}`} aria-label={t('nav.main')}>
          <NavLink to="/habitaciones" className="nav__link">{t('nav.rooms')}</NavLink>
          <NavLink to="/reservar" className="nav__link">{t('nav.book')}</NavLink>

          {user ? (
            <>
              {user.is_admin && (
                <NavLink to="/admin" className="nav__link">
                  <LayoutDashboard size={18} aria-hidden="true" /> {t('nav.admin')}
                </NavLink>
              )}
              <NavLink to="/mis-reservas" className="nav__link">
                <CalendarCheck size={18} aria-hidden="true" /> {t('nav.myReservations')}
              </NavLink>
              <NavLink to="/perfil" className="nav__link">
                <UserRound size={18} aria-hidden="true" /> {user.name.split(' ')[0]}
              </NavLink>
              <button type="button" className="nav__link nav__button" onClick={handleLogout}>
                <LogOut size={18} aria-hidden="true" /> {t('nav.logout')}
              </button>
            </>
          ) : (
            <NavLink to="/entrar" className="nav__link">
              <UserRound size={18} aria-hidden="true" /> {t('nav.login')}
            </NavLink>
          )}

          <label className="lang">
            <span className="sr-only">{t('nav.language')}</span>
            <select
              className="lang__select"
              aria-label={t('nav.language')}
              value={i18n.language}
              onChange={(e) => setLanguage(e.target.value)}
            >
              {LANGUAGES.map((l) => (
                <option key={l.code} value={l.code} lang={l.code}>
                  {l.short} · {l.label}
                </option>
              ))}
            </select>
          </label>
        </nav>
      </div>
    </header>
  );
}
