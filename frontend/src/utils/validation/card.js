import { z } from 'zod';

/**
 * Validación de la tarjeta en el cliente: las mismas reglas que el servidor
 * (backend/app/Rules/CardNumber.php y PayReservationRequest.php).
 */

/** Solo los dígitos: «4242 4242-4242 4242» → «4242424242424242». */
export const cardDigits = (value) => (value ?? '').replace(/[\s-]/g, '');

/** Algoritmo de Luhn (dígito de control de las tarjetas). */
export function passesLuhn(digits) {
  let sum = 0;
  let double = false;
  for (let i = digits.length - 1; i >= 0; i--) {
    let d = Number(digits[i]);
    if (double) {
      d *= 2;
      if (d > 9) d -= 9;
    }
    sum += d;
    double = !double;
  }
  return sum % 10 === 0;
}

/** Marca por los primeros dígitos (igual que FakePaymentGateway::brandOf). */
export function cardBrand(digits) {
  if (/^4/.test(digits)) return 'Visa';
  if (/^(5[1-5]|222[1-9]|22[3-9]\d|2[3-6]\d{2}|27[01]\d|2720)/.test(digits)) return 'Mastercard';
  if (/^3[47]/.test(digits)) return 'American Express';
  return null;
}

/** Escribe el número en grupos de 4 mientras se teclea (Amex: 4-6-5). */
export function formatCardNumber(value) {
  const digits = cardDigits(value).replace(/\D/g, '').slice(0, 19);
  if (/^3[47]/.test(digits)) {
    return [digits.slice(0, 4), digits.slice(4, 10), digits.slice(10, 15)].filter(Boolean).join(' ');
  }
  return digits.replace(/(\d{4})(?=\d)/g, '$1 ');
}

/** «1228» o «12/28» → «12/28». */
export function formatExpiry(value) {
  const digits = value.replace(/\D/g, '').slice(0, 4);
  return digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits;
}

/** «12/28» → { exp_month: 12, exp_year: 2028 } */
export function parseExpiry(value) {
  const match = /^(\d{2})\/(\d{2})$/.exec(value ?? '');
  if (!match) return null;
  return { exp_month: Number(match[1]), exp_year: 2000 + Number(match[2]) };
}

export const cardSchema = z
  .object({
    holder: z.string().trim().min(2, 'validation.nameMin').max(100, 'validation.tooLong'),
    number: z.string().refine((v) => {
      const d = cardDigits(v);
      return /^\d{13,19}$/.test(d) && passesLuhn(d);
    }, 'validation.cardNumber'),
    expiry: z.string(),
    cvc: z.string(),
  })
  .superRefine((d, ctx) => {
    const exp = parseExpiry(d.expiry);
    if (!exp || exp.exp_month < 1 || exp.exp_month > 12) {
      ctx.addIssue({ code: 'custom', path: ['expiry'], message: 'validation.cardExpiry' });
    } else {
      // Caduca al final del mes indicado.
      const end = new Date(exp.exp_year, exp.exp_month, 0, 23, 59, 59);
      if (end < new Date()) ctx.addIssue({ code: 'custom', path: ['expiry'], message: 'validation.cardExpired' });
    }
    const digits = cardBrand(cardDigits(d.number)) === 'American Express' ? 4 : 3;
    if (!new RegExp(`^\\d{${digits}}$`).test(d.cvc)) {
      ctx.addIssue({ code: 'custom', path: ['cvc'], message: digits === 4 ? 'validation.cvc4' : 'validation.cvc3' });
    }
  });
