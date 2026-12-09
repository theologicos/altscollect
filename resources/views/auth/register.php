<?php
/**
 * auth/register.php — the sign-up page (the V for RegisterController::index()).
 *
 * Receives (extracted by Controller::view()):
 *   $errorMessage — server-side validation text ('' on a fresh visit)
 *   $nameValue    — typed name, repopulated after a failed attempt
 *   $emailValue   — typed email, repopulated after a failed attempt
 *
 * The form POSTs to /register (RegisterController::store()).
 *
 * Moved from frontend/register/register.php — only asset/link paths changed.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Create an account</title>
    <link rel="stylesheet" href="/assets/css/login.css">
    <link rel="stylesheet" href="/assets/css/register.css">
</head>
<body>
    <main class="page">
        <section class="card register-card" aria-labelledby="register-title">
            <a class="brand" href="/login">ALTSCOLLECT</a>

            <div class="intro">
                <p class="eyebrow">NO ACCOUNT?</p>
                <h1 id="register-title">Create your account here</h1>
                <p class="subtitle">Fill in your details to get started.</p>
            </div>

            <form class="login-form register-form" method="post" action="/register">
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

            <p class="signup">Already have an account? <a class="text-link" href="/login">Sign in</a></p>
            <p class="signup signup--secondary">Meet <a class="text-link" href="/team">Our Development Team</a></p>
        </section>
    </main>
</body>
</html>
