import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import es from './locales/es.json';
import en from './locales/en.json';
import de from './locales/de.json';

/**
 * Traducciones de la interfaz (español, inglés y alemán).
 *
 * El idioma se elige así: el último que eligió el visitante (guardado en el
 * navegador) → el idioma del navegador → español. Al iniciar sesión se usa
 * el idioma guardado en el perfil del cliente.
 */

export const LANGUAGES = [
  { code: 'es', label: 'Español', short: 'ES' },
  { code: 'en', label: 'English', short: 'EN' },
  { code: 'de', label: 'Deutsch', short: 'DE' },
];
const CODES = LANGUAGES.map((l) => l.code);
const STORAGE_KEY = 'aih.lang';

function initialLanguage() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (CODES.includes(saved)) return saved;
  } catch {
    // Sin acceso al almacenamiento del navegador (modo privado): se ignora.
  }
  const browser = (navigator.language || 'es').slice(0, 2).toLowerCase();
  return CODES.includes(browser) ? browser : 'es';
}

i18n.use(initReactI18next).init({
  resources: { es: { translation: es }, en: { translation: en }, de: { translation: de } },
  lng: initialLanguage(),
  fallbackLng: 'es',
  interpolation: { escapeValue: false }, // React ya escapa el texto (protección XSS)
});

/** Cambia el idioma, lo recuerda y actualiza <html lang>. */
export function changeLanguage(code) {
  if (!CODES.includes(code)) return;
  i18n.changeLanguage(code);
  try {
    localStorage.setItem(STORAGE_KEY, code);
  } catch {
    // Ignorado: el idioma se mantiene mientras la página esté abierta.
  }
}

i18n.on('languageChanged', (lng) => {
  document.documentElement.lang = lng;
});
document.documentElement.lang = i18n.language;

export default i18n;
