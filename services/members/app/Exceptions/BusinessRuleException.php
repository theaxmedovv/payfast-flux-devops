<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Ma'lumot to'g'ri, lekin biznes qoida ruxsat bermaydi (BR-1, 2, 5-8).
 * Javob: HTTP 409 va yagona xato formati.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly int $status = 409,
    ) {
        parent::__construct($message);
    }
}
