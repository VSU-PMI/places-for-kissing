<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ValidationFailed extends \RuntimeException
{
    /**
     * Все нарушения в одну строку: «name: This value should not be blank. year: This field was not expected.».
     */
    public static function fromViolations(ConstraintViolationListInterface $violations): self
    {
        $messages = [];
        foreach ($violations as $violation) {
            // Путь от ограничения Collection: [name] → name, [genreIds][0] → genreIds.0.
            $field = str_replace(['][', '[', ']'], ['.', '', ''], $violation->getPropertyPath());
            $messages[] = $field === '' ? $violation->getMessage() : $field . ': ' . $violation->getMessage();
        }

        return new self(implode(' ', $messages));
    }
}
