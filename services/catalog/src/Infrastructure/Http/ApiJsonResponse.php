<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * JSON-ответ API. Кириллица выводится как есть: {"name":"Боевик"},
 * а не кодами символов.
 */
final class ApiJsonResponse extends JsonResponse
{
    public function __construct(mixed $data, int $status = self::HTTP_OK)
    {
        $this->encodingOptions = self::DEFAULT_ENCODING_OPTIONS | \JSON_UNESCAPED_UNICODE;

        parent::__construct($data, $status);
    }
}
