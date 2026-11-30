<?php

namespace App\Enums;

/**
 * Roles de usuario. Un cliente reserva; un administrador gestiona el hotel.
 */
enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';
}
