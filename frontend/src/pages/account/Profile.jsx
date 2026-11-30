import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { useAuth } from '../../context/AuthContext.jsx';
import { LANGUAGES } from '../../i18n/index.js';
import { applyServerErrors } from '../../utils/apiErrors.js';
import { profileSchema } from '../../utils/validation/schemas.js';

/** Perfil: nombre, teléfono e idioma (el de la web y el de los emails). El email no se puede cambiar. */
export default function Profile() {
  const { t, i18n } = useTranslation();
  const { user, updateProfile, setLanguage } = useAuth();
  const [saved, setSaved] = useState(false);
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('profile.title'));

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(profileSchema),
    defaultValues: { name: user.name, phone: user.phone ?? '' },
  });

  async function onSubmit(values) {
    setSaved(false);
    setFormErrors(null);
    try {
      await updateProfile({ name: values.name, phone: values.phone || null });
      setSaved(true);
    } catch (e) {
      setFormErrors(applyServerErrors(e, setError, ['name', 'phone'], t));
    }
  }

  return (
    <section className="section">
      <div className="container auth">
        <h1>{t('profile.title')}</h1>

        <form className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
          {saved && <Alert type="success">{t('profile.saved')}</Alert>}
          <Alert type="error" messages={formErrors} />
          <Field label={t('fields.email')} hint={t('profile.emailFixed')}>
            {(p) => <input {...p} className="input" value={user.email} readOnly />}
          </Field>
          <Field label={t('fields.name')} error={errors.name?.message}>
            {(p) => <input {...p} autoComplete="name" className="input" {...register('name')} />}
          </Field>
          <Field label={`${t('fields.phone')} (${t('common.optional')})`} error={errors.phone?.message}>
            {(p) => <input {...p} type="tel" autoComplete="tel" className="input" {...register('phone')} />}
          </Field>
          <Field label={t('profile.language')} hint={t('profile.languageHint')}>
            {(p) => (
              <select {...p} className="select" value={i18n.language} onChange={(e) => setLanguage(e.target.value)}>
                {LANGUAGES.map((l) => (
                  <option key={l.code} value={l.code}>{l.label}</option>
                ))}
              </select>
            )}
          </Field>
          <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
            {isSubmitting ? t('common.sending') : t('profile.save')}
          </button>
        </form>
      </div>
    </section>
  );
}
