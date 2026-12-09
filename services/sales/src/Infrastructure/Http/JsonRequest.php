<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Разбирает тело запроса как JSON-объект и проверяет его ограничениями.
 */
final class JsonRequest
{
    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @return array<string, mixed>
     *
     * @throws MalformedRequest если тело не является JSON-объектом
     * @throws ValidationFailed если данные нарушают ограничения
     */
    public function decode(Request $request, Constraint $constraint): array
    {
        try {
            // Без перевода в массивы: так JSON-объект {} отличается от JSON-массива [].
            $body = json_decode($request->getContent(), false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new MalformedRequest('Request body is not valid JSON');
        }

        if (!$body instanceof \stdClass) {
            throw new MalformedRequest('Request body must be a JSON object');
        }

        $data = get_object_vars($body);
        $this->validate($data, $constraint);

        return $data;
    }

    /**
     * @throws ValidationFailed
     */
    public function validate(mixed $data, Constraint $constraint): void
    {
        $violations = $this->validator->validate($data, $constraint);
        if (count($violations) > 0) {
            throw ValidationFailed::fromViolations($violations);
        }
    }
}
