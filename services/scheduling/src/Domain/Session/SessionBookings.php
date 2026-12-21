<?php

declare(strict_types=1);

namespace App\Domain\Session;

use Symfony\Component\Uid\Uuid;

/**
 * Брони и билеты сеанса. Данные принадлежат sales.
 */
interface SessionBookings
{
    /**
     * Есть ли на сеанс действующие брони или проданные билеты.
     */
    public function existFor(Uuid $sessionId): bool;
}
