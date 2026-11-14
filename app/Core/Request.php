<?php

namespace App\Core;

class Request
{
    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function boolean(string $key): bool
    {
        return filter_var(
            $this->input($key, false),
            FILTER_VALIDATE_BOOL
        );
    }

    public function validate(array $rules): array
    {
        $validated = [];

        foreach ($rules as $key => $rule) {
            $value = $this->input($key);

            foreach (explode('|', $rule) as $constraint) {
                if ($constraint === 'required' && empty($value)) {
                    throw new \InvalidArgumentException("$key is required.");
                }

                if ($constraint === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException("$key must be a valid email.");
                }
            }

            $validated[$key] = $value;
        }

        return $validated;
    }

    public function session(): Session
    {
        return new Session();
    }
}
