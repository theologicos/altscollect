<?php

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;

class GuestMiddleware implements Middleware
{
    public function handle(): void
    {
        if (isset($_SESSION['user'])) {
            $request = new Request();

            if ($request->expectsJson()) {
                http_response_code(409);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Already authenticated.',
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }

            header('Location: /dashboard');
            exit;
        }
    }
}
