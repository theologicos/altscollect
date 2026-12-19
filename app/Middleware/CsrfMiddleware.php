<?php

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;
use App\Core\Session;

class CsrfMiddleware implements Middleware
{
    private const STATE_CHANGING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(): void
    {
        $request = new Request();

        if (!in_array($request->method(), self::STATE_CHANGING_METHODS, true)) {
            return;
        }

        $token = $_POST['_csrf_token'] ?? $request->header('X-CSRF-Token');
        $session = new Session();

        if (!$session->verifyToken(is_string($token) ? $token : null)) {
            http_response_code(403);

            if ($request->expectsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid or missing CSRF token.',
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }

            echo '403 - Invalid or missing CSRF token.';
            exit;
        }
    }
}
