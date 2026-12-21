<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Symfony\Component\HttpFoundation\Request;

final class RequestId
{
    public const string HEADER = 'X-Request-ID';

    public static function get(Request $request): string
    {
        $id = $request->attributes->get('_observability_request_id');
        if (is_string($id)) {
            return $id;
        }

        $values = $request->headers->all(self::HEADER);
        $id = count($values) === 1 && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,63}\z/', $values[0]) === 1
            ? $values[0]
            : self::generate();
        $request->attributes->set('_observability_request_id', $id);

        return $id;
    }

    public static function generate(): string
    {
        return bin2hex(random_bytes(16));
    }
}
