<?php

declare(strict_types=1);

namespace App\Application\RegisterViewer;

final readonly class RegisterViewer
{
    public function __construct(
        public string $login,
        public string $password,
    ) {
    }
}
