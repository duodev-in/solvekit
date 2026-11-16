<?php

namespace App\Services\DdManagement;

use RuntimeException;

/**
 * An error answer from the DD Management API, or a connection failure (status 0).
 * Branch on $errorCode, never on the message.
 */
class DdManagementException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $details = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status);
    }

    public function isValidation(): bool
    {
        return $this->errorCode === 'validation_failed';
    }

    /**
     * @return array<string, list<string>>
     */
    public function fieldErrors(): array
    {
        return (array) ($this->details['fields'] ?? []);
    }

    public function isRetryable(): bool
    {
        return $this->status === 0
            || $this->status === 429
            || $this->status >= 500
            || $this->errorCode === 'idempotency_in_progress';
    }
}
