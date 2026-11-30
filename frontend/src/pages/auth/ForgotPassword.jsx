import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { authApi } from '../../api/endpoints.js';
import { applyServerErrors } from '../../utils/apiErrors.js';
import { forgotSchema } from '../../utils/validation/schemas.js';

/**
 * Pedir un enlace para restablecer la contraseña.
 * En local el email no se envía: aparece en el Buzón de pruebas del panel de administración.
 */
export default function ForgotPassword() {
  const { t } = useTranslation();
  const [sent, setSent] = useState(null);
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('auth.forgot.title'));

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({ resolver: zodResolver(forgotSchema) });

  async function onSubmit({ email }) {
    setFormErrors(null);
    try {
      const res = await authApi.forgotPassword(email);
      setSent(res.message);
    } catch (e) {
      setFormErrors(applyServerErrors(e, setError, ['email'], t));
    }
  }

  return (
    <section className="section">
      <div className="container auth">
        <h1>{t('auth.forgot.title')}</h1>
        <p className="muted">{t('auth.forgot.lead')}</p>

        {sent ? (
          <div className="stack">
            <Alert type="success">{sent}</Alert>
            <Alert type="info">{t('auth.forgot.localNote')}</Alert>
            <Link to="/entrar" className="btn btn--secondary">{t('auth.backToLogin')}</Link>
          </div>
        ) : (
          <form className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
            <Alert type="error" messages={formErrors} />
            <Field label={t('fields.email')} error={errors.email?.message}>
              {(p) => <input {...p} type="email" autoComplete="email" className="input" {...register('email')} />}
            </Field>
            <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
              {isSubmitting ? t('common.sending') : t('auth.forgot.submit')}
            </button>
            <p className="small center"><Link to="/entrar">{t('auth.backToLogin')}</Link></p>
          </form>
        )}
      </div>
    </section>
  );
}
