<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Exceptions;

use RuntimeException;

/**
 * Exception thrown when PDF generation fails.
 */
class PDFException extends RuntimeException
{
    public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
