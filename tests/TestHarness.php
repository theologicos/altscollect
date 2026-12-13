<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';
require_once APP_PATH . '/helpers.php';

use App\Core\Database;

final class AssertionFailure extends RuntimeException {}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $prefix = $message !== '' ? $message . ': ' : '';
        throw new AssertionFailure(
            $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

function assertTrue(bool $condition, string $message = 'Expected true'): void
{
    if (!$condition) {
        throw new AssertionFailure($message);
    }
}

function assertContains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        $prefix = $message !== '' ? $message . ': ' : '';
        throw new AssertionFailure($prefix . "Expected string to contain '{$needle}'");
    }
}

function assertNotContains(string $needle, string $haystack, string $message = ''): void
{
    if (str_contains($haystack, $needle)) {
        $prefix = $message !== '' ? $message . ': ' : '';
        throw new AssertionFailure($prefix . "Expected string NOT to contain '{$needle}'");
    }
}

final class HttpClient
{
    private string $cookieFile;
    private string $baseUrl;

    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl    = rtrim($baseUrl ?? ($_ENV['TEST_BASE_URL'] ?? 'http://localhost:8000'), '/');
        $this->cookieFile = sys_get_temp_dir() . '/altscollect_test_' . bin2hex(random_bytes(8)) . '.cookies';
        file_put_contents($this->cookieFile, '');
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    /**
     * @return array{status: int, headers: string, body: string, json: ?array}
     */
    public function request(
        string $method,
        string $path,
        array|string|null $body = null,
        array $headers = [],
        bool $followRedirects = false
    ): array {
        $ch = curl_init($this->baseUrl . $path);
        $rawHeaders = [];

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => $followRedirects,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? json_encode($body) : $body);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("HTTP {$method} {$path} failed: {$err}");
        }

        $status     = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $headerText = substr($raw, 0, $headerSize);
        $bodyText   = substr($raw, $headerSize);
        $decoded    = json_decode($bodyText, true);

        return [
            'status'  => $status,
            'headers' => $headerText,
            'body'    => $bodyText,
            'json'    => is_array($decoded) ? $decoded : null,
        ];
    }

    public function csrfToken(): string
    {
        $res = $this->request('GET', '/api/auth/csrf');
        assertSame(200, $res['status'], 'GET /api/auth/csrf status');
        $token = (string) ($res['json']['data']['csrf_token'] ?? '');
        assertTrue($token !== '', 'Expected non-empty CSRF token');
        return $token;
    }

    public function loginApi(string $email, string $password): string
    {
        $csrf = $this->csrfToken();
        $res  = $this->request('POST', '/api/auth/login', [
            'email'    => $email,
            'password' => $password,
        ], [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-CSRF-Token: ' . $csrf,
        ]);
        assertSame(200, $res['status'], "API login failed for {$email}");
        $newToken = (string) ($res['json']['data']['csrf_token'] ?? '');
        return $newToken !== '' ? $newToken : $csrf;
    }

    public function jsonPost(string $path, array $payload, string $csrf): array
    {
        return $this->request('POST', $path, $payload, [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-CSRF-Token: ' . $csrf,
        ]);
    }

    public function jsonPut(string $path, array $payload, string $csrf): array
    {
        return $this->request('PUT', $path, $payload, [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-CSRF-Token: ' . $csrf,
        ]);
    }

    public function jsonPatch(string $path, array $payload, string $csrf): array
    {
        return $this->request('PATCH', $path, $payload, [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-CSRF-Token: ' . $csrf,
        ]);
    }

    public function formPost(string $path, array $fields): array
    {
        return $this->request('POST', $path, http_build_query($fields), [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
    }
}

function testDb(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = Database::get();
    }
    return $pdo;
}
