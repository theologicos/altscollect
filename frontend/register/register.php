<?php
/**
 *
 * The form posts "name", "email", "password" and "confirm-password" to this
 * page. TODO(backend): replace the placeholder handler with the real insert
 * (hash the password with password_hash()) and then sign the user in.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

session_start();

$errorMessage = '';
$nameValue    = '';
$emailValue   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameValue        = trim($_POST['name'] ?? '');
    $emailValue       = trim($_POST['email'] ?? '');
    $password         = (string) ($_POST['password'] ?? '');
    $confirmPassword  = (string) ($_POST['confirm-password'] ?? '');

    if ($nameValue === '' || $emailValue === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = 'Please fill in every field.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'The passwords you entered do not match.';
    } elseif (strlen($password) < 12) {
        $errorMessage = 'Please use a password with at least 12 characters.';
    } else {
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
        //   header('Location: ' . $redirect);   // ../Dashboard/dashboard.php
        //   exit;

        // Placeholder accepted-until-backend flow: nothing is stored yet.
        // Send the visitor to the sign-in page, just as a real signup would.
        header('Location: ../login/index.php');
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
    <title>Create an account</title>
    <link rel="stylesheet" href="../login/login.css">
    <link rel="stylesheet" href="register.css">
</head>
<body>
    <main class="page">
        <section class="card register-card" aria-labelledby="register-title">
            <a class="brand" href="../login/index.php">ALTSCOLLECT</a>

            <div class="intro">
                <p class="eyebrow">NO ACCOUNT?</p>
                <h1 id="register-title">Create your account here</h1>
                <p class="subtitle">Fill in your details to get started.</p>
            </div>

            <form class="login-form register-form" method="post" action="register.php">
                <?php if ($errorMessage !== ''): ?>
                    <p class="form-error" role="alert"><?= e($errorMessage) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" placeholder="Your name" autocomplete="name" value="<?= e($nameValue) ?>" required>
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" value="<?= e($emailValue) ?>" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" placeholder="Create a password" autocomplete="new-password" required>
                </div>

                <div class="field">
                    <label for="confirm-password">Confirm password</label>
                    <input id="confirm-password" name="confirm-password" type="password" placeholder="Enter your password again" autocomplete="new-password" required>
                </div>

                <button class="submit-button" type="submit">Create account</button>
            </form>

            <p class="signup">Already have an account? <a class="text-link" href="../login/index.php">Sign in</a></p>
        </section>
    </main>
</body>
</html>
