<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

final class Unauthorized extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Authentication required');
    }
}
