<?php

namespace App\Http\Requests;

use App\Rules\CardNumber;
use App\Services\Payments\FakePaymentGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Datos de la tarjeta para pagar una reserva (pasarela SIMULADA).
 *
 * { "holder": "Ana López", "number": "4242 4242 4242 4242", "exp_month": 12, "exp_year": 2028, "cvc": "123" }
 *
 * El número completo y el CVC solo se usan durante la petición: nunca se
 * guardan ni se escriben en el log (solo la marca y los 4 últimos dígitos).
 */
class PayReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la propiedad de la reserva la comprueba ReservationPolicy
    }

    public function rules(): array
    {
        $year = (int) date('Y');

        return [
            'holder' => ['required', 'string', 'min:2', 'max:100'],
            'number' => ['required', 'string', 'max:30', new CardNumber],
            'exp_month' => ['required', 'integer', 'min:1', 'max:12'],
            'exp_year' => ['required', 'integer', 'min:'.$year, 'max:'.($year + 20)],
            'cvc' => ['required', 'string', 'regex:/^\d{3,4}$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['exp_month', 'exp_year', 'number', 'cvc'])) {
                return;
            }

            // Caduca el último día del mes indicado.
            $expires = CarbonImmutable::create((int) $this->input('exp_year'), (int) $this->input('exp_month'), 1)->endOfMonth();
            if ($expires->isPast()) {
                $v->errors()->add('exp_month', __('payment.expired_card'));
            }

            // American Express usa CVC de 4 dígitos; el resto, de 3.
            $brand = FakePaymentGateway::brandOf(CardNumber::digits($this->input('number')));
            $expected = $brand === 'American Express' ? 4 : 3;
            if (strlen($this->input('cvc')) !== $expected) {
                $v->errors()->add('cvc', __('payment.invalid_cvc', ['digits' => $expected]));
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'holder' => __('payment.fields.holder'),
            'number' => __('payment.fields.number'),
            'exp_month' => __('payment.fields.exp_month'),
            'exp_year' => __('payment.fields.exp_year'),
            'cvc' => __('payment.fields.cvc'),
        ];
    }
}
