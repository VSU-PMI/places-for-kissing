<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(): ApiJsonResponse
    {
        return new ApiJsonResponse(['status' => 'ok']);
    }
}
