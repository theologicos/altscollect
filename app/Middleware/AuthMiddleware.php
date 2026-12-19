<?php

namespace App\Middleware;

use App\Core\Database;
use App\Core\Middleware;
use App\Core\Request;
use App\Models\User;

class AuthMiddleware implements Middleware
{
    public function handle(): void
    {
        self::requireActiveUser(new Request());
    }

    /**
     * Resolve the currently authenticated active user from the database,
     * refreshing session user data so role changes apply immediately and
     * revoking sessions for deactivated or deleted accounts.
     *
     * @return array<string, mixed>
     */
    public static function requireActiveUser(Request $request): array
    {
        $session     = $request->session();
        $sessionUser = $session->get('user');
        $userId      = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        if ($userId <= 0) {
            self::deny($request, 401, 'Authentication required.');
        }

        $liveUser = (new User(Database::get()))->findPublicById($userId);

        if ($liveUser === null) {
            $session->invalidate();
            $session->regenerateToken();
            self::deny($request, 401, 'Authenticated account no longer exists.');
        }

        if (!($liveUser['is_active'] ?? false)) {
            $session->invalidate();
            $session->regenerateToken();
            $session->flash('error', 'This staff account is deactivated. Contact your Fleet Administrator.');
            self::deny($request, 403, 'This staff account is deactivated. Contact your Fleet Administrator.');
        }

        $session->put('user', $liveUser);

        return $liveUser;
    }

    private static function deny(Request $request, int $status, string $message): never
    {
        if ($request->expectsJson()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
            ], JSON_UNESCAPED_SLASHES);
            exit;
        }

        header('Location: /login');
        exit;
    }
}
