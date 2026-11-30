import { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useTranslation } from 'react-i18next';
import { Alert, Field, useDocumentTitle } from '../../components/ui.jsx';
import { safeReturnPath } from '../../utils/navigation.js';
import { useAuth } from '../../context/AuthContext.jsx';
import { applyServerErrors } from '../../utils/apiErrors.js';
import { registerSchema } from '../../utils/validation/schemas.js';

/** Crear cuenta de cliente. El idioma de la cuenta es el que tiene la web en ese momento. */
export default function Register() {
  const { t, i18n } = useTranslation();
  const { register: createAccount } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const back = safeReturnPath(params.get('volver'));
  const [formErrors, setFormErrors] = useState(null);
  useDocumentTitle(t('auth.register.title'));

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({ resolver: zodResolver(registerSchema) });

  async function onSubmit(values) {
    setFormErrors(null);
    try {
      await createAccount({ ...values, phone: values.phone || null, locale: i18n.language });
      navigate(back, { replace: true });
    } catch (e) {
      setFormErrors(applyServerErrors(e, setError, ['name', 'email', 'phone', 'password', 'password_confirmation'], t));
    }
  }

  return (
    <section className="section">
      <div className="container auth">
        <h1>{t('auth.register.title')}</h1>
        <p className="muted">{t('auth.register.lead')}</p>

        <form className="panel form" onSubmit={handleSubmit(onSubmit)} noValidate>
          <Alert type="error" messages={formErrors} />
          <Field label={t('fields.name')} error={errors.name?.message}>
            {(p) => <input {...p} autoComplete="name" className="input" {...register('name')} />}
          </Field>
          <Field label={t('fields.email')} error={errors.email?.message}>
            {(p) => <input {...p} type="email" autoComplete="email" className="input" {...register('email')} />}
          </Field>
          <Field label={`${t('fields.phone')} (${t('common.optional')})`} error={errors.phone?.message}>
            {(p) => <input {...p} type="tel" autoComplete="tel" className="input" {...register('phone')} />}
          </Field>
          <Field label={t('fields.password')} hint={t('auth.passwordRules')} error={errors.password?.message}>
            {(p) => <input {...p} type="password" autoComplete="new-password" className="input" {...register('password')} />}
          </Field>
          <Field label={t('fields.passwordConfirm')} error={errors.password_confirmation?.message}>
            {(p) => <input {...p} type="password" autoComplete="new-password" className="input" {...register('password_confirmation')} />}
          </Field>
          <button type="submit" className="btn btn--primary btn--block" disabled={isSubmitting}>
            {isSubmitting ? t('common.sending') : t('auth.register.submit')}
          </button>
        </form>

        <p className="center">
          {t('auth.register.haveAccount')} <Link to={`/entrar?volver=${encodeURIComponent(back)}`}>{t('nav.login')}</Link>
        </p>
      </div>
    </section>
  );
}
