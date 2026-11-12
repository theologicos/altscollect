<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * LoginController — sign in (GET/POST /login) and sign out (GET /logout).
 *
 * Ported from frontend/login/index.php + frontend/login/logout.php. The
 * page body now lives in resources/views/auth/login.php; this controller
 * only prepares the two variables that view needs ($errorMessage and
 * $emailValue) and handles the POST.
 *
 * Data flow, GET  /login:  → index()      → view with empty error/fields
 * Data flow, POST /login:  → authenticate() → validate → redirect /dashboard
 * Data flow, GET  /logout: → logout()     → wipe session → redirect /login
 */
class LoginController extends Controller
{
    /**
     * GET /login — show the sign-in form.
     * Both variables start empty on a fresh visit; authenticate() re-fills
     * them only when it needs to re-render... which it never does in this
     * flow (errors currently redirect back, see TODO below), so they stay
     * empty here. They are kept as view data so the view keeps working when
     * the re-render-on-error flow is added.
     */
    public function index(): void
    {
        $this->view('auth/login', [
            'errorMessage' => '',
            'emailValue'   => '',
        ]);
    }

    /**
     * POST /login — the form posts "email" and "password" here.
     *
     * TODO(backend): replace the placeholder credentials check with the real
     * users-table lookup and session bootstrap, then the rest of the app is
     * already wired up (routes → dashboard).
     */
    public function authenticate(): void
    {
        // Only form submissions make sense on this endpoint; anything else
        // (a stray GET click, a bot) is bounced back to the form.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
        }

        $emailValue = trim((string) ($_POST['email'] ?? ''));
        $password   = (string) ($_POST['password'] ?? '');

        if ($emailValue === '' || $password === '') {
            // TODO(backend): re-render the form with $errorMessage instead of
            // redirecting, so the typed email is preserved. Kept as a redirect
            // for now to match the placeholder flow.
            $this->redirect('/login');
        }

        // TODO(backend): verify the credentials here, for example:
        //
        //   $user = find_user_by_email($emailValue);      // your query/model
        //   if (!$user || !password_verify($password, $user['password_hash'])) {
        //       $this->redirect('/login');   // with an error flash
        //   }

        // Placeholder accepted-until-backend flow:
        // session_regenerate_id() rotates the session id so a session-fixation
        // attempt (a known id planted before login) is neutralised.
        session_regenerate_id(true);
        $_SESSION['user_email'] = $emailValue;

        $this->redirect('/dashboard');
    }

    /**
     * GET /logout — clear the session completely, then back to /login.
     *
     * Ported verbatim from frontend/login/logout.php (path changed only).
     * TODO(backend): also clear "remember me" cookies and any issued auth
     * tokens here.
     */
    public function logout(): void
    {
        $_SESSION = [];

        // Also invalidate the session cookie on the browser side, so a refresh
        // does not silently resurrect an empty session id.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();

        $this->redirect('/login');
    }
}
