<?php

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;

class AuthMiddleware implements Middleware
{
    public function handle(): void
    {
        if (!isset($_SESSION['user'])) {
            $request = new Request();

            if ($request->expectsJson()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Authentication required.',
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }

            header('Location: /login');
            exit;
        }
    }
}
