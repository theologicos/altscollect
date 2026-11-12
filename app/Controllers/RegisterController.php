<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * RegisterController — create an account (GET/POST /register).
 *
 * Ported from frontend/register/register.php. The page body lives in
 * resources/views/auth/register.php; this controller prepares the two
 * repopulation variables the view needs ($nameValue, $emailValue) and
 * handles the POST with the same validation rules as before.
 *
 * Data flow, GET  /register: → index() → view with empty form fields
 * Data flow, POST /register: → store() → validate → redirect /login
 */
class RegisterController extends Controller
{
    /**
     * GET /register — show the empty sign-up form.
     */
    public function index(): void
    {
        $this->view('auth/register', [
            'errorMessage' => '',
            'nameValue'    => '',
            'emailValue'   => '',
        ]);
    }

    /**
     * POST /register — the form posts "name", "email", "password" and
     * "confirm-password" here. Validation is unchanged from the old page.
     *
     * TODO(backend): replace the placeholder handler with the real insert
     * (hash the password with password_hash()) and then sign the user in.
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/register');
        }

        $nameValue       = trim((string) ($_POST['name'] ?? ''));
        $emailValue      = trim((string) ($_POST['email'] ?? ''));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm-password'] ?? '');

        if ($nameValue === '' || $emailValue === '' || $password === '' || $confirmPassword === '') {
            // TODO(backend): re-render the form with $errorMessage and the
            // typed values preserved (pass them back into the view) instead
            // of bouncing to the login page. Kept as a redirect for now to
            // match the placeholder flow.
            $this->redirect('/register');
        }

        if ($password !== $confirmPassword) {
            $this->redirect('/register');
        }

        if (strlen($password) < 12) {
            $this->redirect('/register');
        }

        // TODO(backend): create the account, for example:
        //
        //   insert_user([
        //       'name'          => $nameValue,
        //       'email'         => $emailValue,
        //       'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        //   ]);
        //
        //   session_regenerate_id(true);
        //   $_SESSION['user_email'] = $emailValue;
        //   $this->redirect('/dashboard');

        // Placeholder accepted-until-backend flow: nothing is stored yet.
        // Send the visitor to the sign-in page, just as a real signup would.
        $this->redirect('/login');
    }
}
