<?php

namespace App\Middleware;

use App\Core\Middleware;

class AuthMiddleware implements Middleware
{
    public function handle(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: /login');
            exit;
        }
    }
}
