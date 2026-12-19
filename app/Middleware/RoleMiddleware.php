<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;
use App\Core\Roles;

class RoleMiddleware implements Middleware
{
    /**
     * @param list<string> $allowedRoles
     */
    public function __construct(private array $allowedRoles = []) {}

    public function handle(): void
    {
        $request  = new Request();
        $liveUser = AuthMiddleware::requireActiveUser($request);
        $role     = (string) ($liveUser['role'] ?? '');

        if (!in_array($role, $this->allowedRoles, true)) {
            http_response_code(403);

            if ($request->expectsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Forbidden. You do not have permission to access this resource.',
                ], JSON_UNESCAPED_SLASHES);
                exit;
            }

            $homePath  = Roles::homePath($role);
            $roleLabel = Roles::label($role);
            require VIEWS_PATH . '/errors/403.php';
            exit;
        }
    }
}
