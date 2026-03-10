<?php

declare(strict_types=1);

namespace Mesh\Exception;

use Exception;

class MeshException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 0
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
