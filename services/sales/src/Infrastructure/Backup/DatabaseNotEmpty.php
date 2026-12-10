<?php

declare(strict_types=1);

namespace App\Infrastructure\Backup;

final class DatabaseNotEmpty extends \RuntimeException
{
    public function __construct(string $table)
    {
        parent::__construct(sprintf('Table "%s" is not empty', $table));
    }
}
