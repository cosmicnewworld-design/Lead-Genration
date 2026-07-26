<?php

namespace App\Exceptions;

use RuntimeException;

class RateLimitExceededException extends RuntimeException
{
    public function __construct(
        string $message,
        private int $retryAfterSeconds = 120
    ) {
        parent::__construct($message);
    }

    public function retryAfterSeconds(): int
    {
        return max(1, min(3600, $this->retryAfterSeconds));
    }
}
