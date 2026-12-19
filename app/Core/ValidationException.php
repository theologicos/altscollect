<?php

namespace App\Core;

class ValidationException extends \InvalidArgumentException
{
    public function __construct(
        private array $errors,
        string $message = 'Validation failed.',
        int $code = 422,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
