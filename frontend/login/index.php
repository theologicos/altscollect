<?php
/**
 *
 * The form posts "email" and "password" to this page. TODO(backend): replace
 * the placeholder credentials check with the real users-table lookup and
 * session bootstrap, then the rest of the app is already wired up.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

session_start();

$errorMessage = '';
$emailValue   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim($_POST['email'] ?? '');
    $password   = (string) ($_POST['password'] ?? '');

    if ($emailValue === '' || $password === '') {
        $errorMessage = 'Please fill in both your email address and password.';
    } else {
        // TODO(backend): verify the credentials here, for example:
        //
        //   $user = find_user_by_email($emailValue);      // your query/model
        //   if (!$user || !password_verify($password, $user['password_hash'])) {
        //       $errorMessage = 'Incorrect email or password.';
        //   } else {
        //       session_regenerate_id(true);
        //       $_SESSION['user_id']    = $user['id'];
        //       $_SESSION['user_email'] = $user['email'];
        //       header('Location: ' . $redirect);
        //       exit;
        //   }

        // Placeholder accepted-until-backend flow:
        session_regenerate_id(true);
        $_SESSION['user_email'] = $emailValue;

        header('Location: ../Dashboard/dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="../favicon.svg">
    <title>Sign in</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <main class="page">
        <section class="card" aria-labelledby="login-title">
            <a class="brand" href="#" aria-label="Northstar home">
                <span>ALTSCOLLECT</span>
            </a>

            <div class="intro">
                <p class="eyebrow">WELCOME USER</p>
                <h1 id="login-title">Sign in to your account</h1>
                <p class="subtitle">Enter your details below to continue.</p>
            </div>

            <form class="login-form" method="post" action="index.php">
                <?php if ($errorMessage !== ''): ?>
                    <p class="form-error" role="alert"><?= e($errorMessage) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        value="<?= e($emailValue) ?>"
                        required
                    >
                </div>

                <div class="field">
                    <div class="label-row">
                        <label for="password">Password</label>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="submit-button" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>

            <p class="signup">Don't have an account? <a class="text-link" href="../register/register.php">Create one</a></p>
        </section>
    </main>
</body>
</html>
