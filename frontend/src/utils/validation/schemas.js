import { z } from 'zod';
import { addDays, nightsBetween, todayInHotel } from '../format.js';

/**
 * Validación en el cliente con zod. Son LAS MISMAS reglas que valida el
 * servidor (backend/app/Http/Requests y config/hotel.php): si se cambia una,
 * hay que cambiar la otra.
 *
 * Los mensajes son claves de traducción (src/i18n/locales/*.json → «validation»);
 * el componente FormField las traduce al mostrarlas.
 */

// Mismos límites que config/hotel.php
export const LIMITS = {
  maxNights: 30,
  maxDaysAhead: 365,
  maxRooms: 5,
  specialRequestsMax: 1000,
  passwordMin: 8,
  passwordMax: 72,
};

const PHONE_REGEX = /^[0-9+\s()-]{6,30}$/;

const email = z
  .string()
  .trim()
  .min(1, 'validation.required')
  .max(255, 'validation.tooLong')
  .email('validation.email');

const password = z
  .string()
  .min(LIMITS.passwordMin, 'validation.passwordMin')
  .max(LIMITS.passwordMax, 'validation.tooLong')
  .regex(/\p{L}/u, 'validation.passwordLetters')
  .regex(/\d/, 'validation.passwordNumbers');

const phone = z
  .string()
  .trim()
  .refine((v) => v === '' || PHONE_REGEX.test(v), 'validation.phone');

/* ---------- Cuenta ---------- */

export const loginSchema = z.object({
  email,
  password: z.string().min(1, 'validation.required').max(LIMITS.passwordMax, 'validation.tooLong'),
  remember: z.boolean().optional(),
});

export const registerSchema = z
  .object({
    name: z.string().trim().min(2, 'validation.nameMin').max(120, 'validation.tooLong'),
    email,
    phone,
    password,
    password_confirmation: z.string(),
  })
  .refine((d) => d.password === d.password_confirmation, {
    path: ['password_confirmation'],
    message: 'validation.passwordMatch',
  });

export const forgotSchema = z.object({ email });

export const resetSchema = z
  .object({ password, password_confirmation: z.string() })
  .refine((d) => d.password === d.password_confirmation, {
    path: ['password_confirmation'],
    message: 'validation.passwordMatch',
  });

export const profileSchema = z.object({
  name: z.string().trim().min(2, 'validation.nameMin').max(120, 'validation.tooLong'),
  phone,
});

/* ---------- Búsqueda y reserva ---------- */

/** Fechas de estancia: llegada hoy o después (hora de Madrid), hasta 1 año vista, máx. 30 noches. */
export const staySchema = z
  .object({
    check_in: z.string().min(1, 'validation.required'),
    check_out: z.string().min(1, 'validation.required'),
    guests: z.coerce.number().int().min(1, 'validation.guestsMin').max(20, 'validation.guestsMax'),
  })
  .superRefine((d, ctx) => {
    const today = todayInHotel();
    if (d.check_in && d.check_in < today) {
      ctx.addIssue({ code: 'custom', path: ['check_in'], message: 'validation.checkInPast' });
    }
    if (d.check_in && d.check_in > addDays(today, LIMITS.maxDaysAhead)) {
      ctx.addIssue({ code: 'custom', path: ['check_in'], message: 'validation.checkInTooFar' });
    }
    if (d.check_in && d.check_out && d.check_out <= d.check_in) {
      ctx.addIssue({ code: 'custom', path: ['check_out'], message: 'validation.checkOutAfter' });
    } else if (nightsBetween(d.check_in, d.check_out) > LIMITS.maxNights) {
      ctx.addIssue({ code: 'custom', path: ['check_out'], message: 'validation.maxNights' });
    }
  });

export const detailsSchema = z.object({
  special_requests: z.string().max(LIMITS.specialRequestsMax, 'validation.tooLong').optional(),
});
