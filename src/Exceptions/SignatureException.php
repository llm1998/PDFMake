<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Exceptions;

use RuntimeException;

/**
 * Exception thrown when a signature operation fails.
 */
class SignatureException extends RuntimeException
{
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
