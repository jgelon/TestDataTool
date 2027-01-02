<?php

declare(strict_types=1);

namespace JGelon\TestDataTool;

use RuntimeException;

/** The API answered with an error. */
class TestDataToolException extends RuntimeException
{
    /**
     * @param  array<string, array<int, string>>  $errors  validation messages per field (422)
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly array $errors = [],
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message, $status);
    }

    /** The key is missing, wrong, expired or revoked. */
    public function isUnauthorized(): bool
    {
        return $this->status === 401;
    }

    /** The key is valid but may not do this (no permission, or a read-only key for a write). */
    public function isForbidden(): bool
    {
        return $this->status === 403;
    }

    public function isNotFound(): bool
    {
        return $this->status === 404;
    }

    /** Already claimed. */
    public function isConflict(): bool
    {
        return $this->status === 409;
    }

    /** The input was refused, see `$errors`. */
    public function isValidation(): bool
    {
        return $this->status === 422;
    }

    /** Too many requests, see `$retryAfterSeconds`. */
    public function isRateLimited(): bool
    {
        return $this->status === 429;
    }
}
