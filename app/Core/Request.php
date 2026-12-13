<?php

namespace App\Core;

class Request
{
    private ?array $jsonBody = null;
    private array $routeParams = [];

    public function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public function uri(): string
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        if ($path !== '/') {
            $path = rtrim($path, '/') ?: '/';
        }

        return $path;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$normalized])) {
            return (string) $_SERVER[$normalized];
        }

        if (strcasecmp($name, 'Content-Type') === 0 && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }

        return $default;
    }

    public function expectsJson(): bool
    {
        if (str_starts_with($this->uri(), '/api/')) {
            return true;
        }

        $accept = strtolower((string) $this->header('Accept', ''));
        return str_contains($accept, 'application/json');
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function all(): array
    {
        return [...$_GET, ...$_POST, ...$this->json()];
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $json = $this->json();

        if (array_key_exists($key, $json)) {
            return $json[$key];
        }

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
        $errors = [];

        foreach ($rules as $key => $rule) {
            $isSecret = str_contains($key, 'password');
            $value    = $this->input($key);
            if (!$isSecret && is_string($value)) {
                $value = trim($value);
            }

            $isBlank     = $value === null || (is_string($value) && trim($value) === '') || $value === [];
            $constraints = is_array($rule) ? $rule : explode('|', (string) $rule);

            foreach ($constraints as $constraint) {
                $constraint = trim((string) $constraint);

                if ($constraint === 'required' && $isBlank) {
                    $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . ' is required.';
                    continue;
                }

                if ($isBlank) {
                    continue;
                }

                if ($constraint === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . ' must be a valid email address.';
                } elseif (str_starts_with($constraint, 'min:')) {
                    $min = (int) substr($constraint, 4);
                    if (strlen((string) $value) < $min) {
                        $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . " must be at least {$min} characters.";
                    }
                } elseif (str_starts_with($constraint, 'max:')) {
                    $max = (int) substr($constraint, 4);
                    if (strlen((string) $value) > $max) {
                        $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . " must not exceed {$max} characters.";
                    }
                } elseif ($constraint === 'numeric' && !is_numeric($value)) {
                    $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . ' must be a number.';
                } elseif (str_starts_with($constraint, 'in:')) {
                    $allowed = array_map('trim', explode(',', substr($constraint, 3)));
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$key] ??= ucfirst(str_replace(['_', '-'], ' ', $key)) . ' must be one of: ' . implode(', ', $allowed) . '.';
                    }
                }
            }

            $validated[$key] = $value;
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }

    public function session(): Session
    {
        return new Session();
    }

    private function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (!str_contains($contentType, 'application/json')) {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $decoded = json_decode($raw, true);
        $this->jsonBody = is_array($decoded) ? $decoded : [];

        return $this->jsonBody;
    }
}
