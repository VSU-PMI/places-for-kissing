<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ValidationFailed extends \RuntimeException
{
    public static function fromViolations(ConstraintViolationListInterface $violations): self
    {
        return new self(implode('; ', array_map(static fn ($v) => (string) $v, $violations->getIterator()->getArrayCopy())));
    }
}
