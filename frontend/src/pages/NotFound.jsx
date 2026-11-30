import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useDocumentTitle } from '../components/ui.jsx';

/** Página 404. */
export default function NotFound() {
  const { t } = useTranslation();
  useDocumentTitle(t('notFound.title'));

  return (
    <section className="section">
      <div className="container narrow center">
        <img src="/images/palms.svg" alt="" width="280" height="213" className="centered-art" />
        <h1>{t('notFound.title')}</h1>
        <p className="muted">{t('notFound.text')}</p>
        <Link to="/" className="btn btn--primary">{t('notFound.home')}</Link>
      </div>
    </section>
  );
}
