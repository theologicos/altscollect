<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * HomeController — the site front door (GET /).
 *
 * This page renders NOTHING itself. Its only job is to decide where a
 * visitor landing on the root URL belongs:
 *
 *     signed in  ( $_SESSION['user_email'] is set )  →  /dashboard
 *     fresh visitor ( no session )                   →  /login
 *
 * That is exactly the behaviour the old frontend/index.php had; the only
 * thing that changed is WHERE the decision lives. It used to be a bare
 * script inside frontend/, now it is a routed controller action so every
 * request — including the root — flows through public/index.php → router.
 *
 * TODO(backend): replace the session-key check with the real auth guard
 * once user accounts live in the database (e.g. an AuthService or a check
 * against the users table).
 */
class HomeController extends Controller
{
    public function index(): void
    {
        // The session was already started by public/index.php, so we can read
        // login state directly.
        $signedIn = !empty($_SESSION['user_email']);

        // Controller::redirect() sends the Location header and stops.
        $this->redirect($signedIn ? '/dashboard' : '/login');
    }
}
