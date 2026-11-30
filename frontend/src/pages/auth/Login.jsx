import { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { safeReturnPath } from '../../utils/navigation.js';
import { useAuth } from '../../context/AuthContext.jsx';
import { applyServerErrors } from '../../utils/apiErrors.js';
import { loginSchema } from '../../utils/validation/schemas.js';

/** Iniciar sesión. Después vuelve a la página indicada en ?volver= (o a «Mis reservas»). */
export default function Login() {
  const { t } = useTranslation();
  const { login } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const back = safeReturnPath(params.get('volver'));
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('auth.login.title'));

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({ resolver: zodResolver(loginSchema), defaultValues: { remember: false } });

  async function onSubmit(values) {
    setFormErrors(null);
    try {
      await login(values);
      navigate(back, { replace: true });
    } catch (e) {
      setFormErrors(applyServerErrors(e, setError, ['email', 'password'], t));
    }
  }

  return (
    <section className="section">
      <div className="container auth">
        <h1>{t('auth.login.title')}</h1>
        <p className="muted">{t('auth.login.lead')}</p>

        <form className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
          <Alert type="error" messages={formErrors} />
          <Field label={t('fields.email')} error={errors.email?.message}>
            {(p) => <input {...p} type="email" autoComplete="email" className="input" {...register('email')} />}
          </Field>
          <Field label={t('fields.password')} error={errors.password?.message}>
            {(p) => <input {...p} type="password" autoComplete="current-password" className="input" {...register('password')} />}
          </Field>
          <label className="checkbox">
            <input type="checkbox" {...register('remember')} /> {t('auth.login.remember')}
          </label>
          <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
            {isSubmitting ? t('common.sending') : t('auth.login.submit')}
          </button>
          <p className="small center">
            <Link to="/recuperar">{t('auth.login.forgot')}</Link>
          </p>
        </form>

        <p className="center">
          {t('auth.login.noAccount')}{' '}
          <Link to={`/registro?volver=${encodeURIComponent(back)}`}>{t('auth.register.submit')}</Link>
        </p>
      </div>
    </section>
  );
}
