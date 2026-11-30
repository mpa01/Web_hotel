import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { authApi } from '../../api/endpoints.js';
import { applyServerErrors } from '../../utils/apiErrors.js';
import { resetSchema } from '../../utils/validation/schemas.js';

/** Nueva contraseña desde el enlace del email: /reset-password?token=…&email=… */
export default function ResetPassword() {
  const { t } = useTranslation();
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const email = params.get('email') ?? '';
  const [done, setDone] = useState(null);
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('auth.reset.title'));

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({ resolver: zodResolver(resetSchema) });

  async function onSubmit(values) {
    setFormErrors(null);
    try {
      const res = await authApi.resetPassword({ ...values, token, email });
      setDone(res.message);
    } catch (e) {
      setFormErrors(applyServerErrors(e, setError, ['password', 'password_confirmation'], t));
    }
  }

  return (
    <section className="section">
      <div className="container auth">
        <h1>{t('auth.reset.title')}</h1>

        {!token || !email ? (
          <Alert type="error" title={t('auth.reset.invalidLink')}>
            <Link to="/recuperar">{t('auth.reset.requestNew')}</Link>
          </Alert>
        ) : done ? (
          <div className="stack">
            <Alert type="success">{done}</Alert>
            <Link to="/entrar" className="btn btn--primary">{t('nav.login')}</Link>
          </div>
        ) : (
          <form className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
            <p className="muted">{t('auth.reset.lead', { email })}</p>
            <Alert type="error" messages={formErrors} />
            <Field label={t('fields.newPassword')} hint={t('auth.passwordRules')} error={errors.password?.message}>
              {(p) => <input {...p} type="password" autoComplete="new-password" className="input" {...register('password')} />}
            </Field>
            <Field label={t('fields.passwordConfirm')} error={errors.password_confirmation?.message}>
              {(p) => <input {...p} type="password" autoComplete="new-password" className="input" {...register('password_confirmation')} />}
            </Field>
            <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
              {isSubmitting ? t('common.sending') : t('auth.reset.submit')}
            </button>
          </form>
        )}
      </div>
    </section>
  );
}
