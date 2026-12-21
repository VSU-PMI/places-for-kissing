<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Роль пользователя: администратор управляет данными, кассир продаёт билеты, зритель бронирует места.
 */
enum Role: string
{
    case Admin = 'admin';
    case Cashier = 'cashier';
    case Viewer = 'viewer';
}
