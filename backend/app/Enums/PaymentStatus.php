<?php

namespace App\Enums;

/**
 * Resultado de un movimiento en la pasarela de pago simulada.
 */
enum PaymentStatus: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
