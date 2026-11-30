<?php

namespace App\Enums;

/**
 * Tipo de movimiento de dinero: cobro al reservar o reembolso al cancelar.
 */
enum PaymentType: string
{
    case Charge = 'charge';
    case Refund = 'refund';
}
