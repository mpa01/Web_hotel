import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { authApi } from '../api/endpoints.js';
import { changeLanguage } from '../i18n/index.js';

/**
 * Sesión del usuario en toda la web.
 *
 * Al cargar la página se pregunta a la API quién está conectado (GET /me):
 * la sesión vive en una cookie httpOnly que JavaScript no puede leer, así que
 * es la única forma de saberlo (y nunca se guardan tokens en el navegador).
 */
const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  // ¿Hay una sesión abierta?
  useEffect(() => {
    authApi
      .me()
      .then(setUser)
      .catch(() => setUser(null)) // 401: nadie conectado
      .finally(() => setLoading(false));
  }, []);

  /** Al entrar, la web pasa al idioma guardado en el perfil del cliente. */
  const startSession = useCallback((loggedUser) => {
    setUser(loggedUser);
    if (loggedUser?.locale) changeLanguage(loggedUser.locale);
    return loggedUser;
  }, []);

  const login = useCallback((credentials) => authApi.login(credentials).then(startSession), [startSession]);
  const register = useCallback((fields) => authApi.register(fields).then(startSession), [startSession]);

  const logout = useCallback(async () => {
    try {
      await authApi.logout();
    } finally {
      setUser(null);
    }
  }, []);

  const updateProfile = useCallback((fields) => authApi.updateProfile(fields).then(setUser), []);

  /** Cambia el idioma de la web y, si hay sesión, lo guarda en el perfil (para los emails). */
  const setLanguage = useCallback(
    (code) => {
      changeLanguage(code);
      if (user && user.locale !== code) {
        authApi.updateProfile({ locale: code }).then(setUser).catch(() => {});
      }
    },
    [user],
  );

  const value = useMemo(
    () => ({ user, loading, login, register, logout, updateProfile, setLanguage }),
    [user, loading, login, register, logout, updateProfile, setLanguage],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth debe usarse dentro de <AuthProvider>');
  return ctx;
}
