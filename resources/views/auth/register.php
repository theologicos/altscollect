<?php

use App\Core\Vite;

/**
 * auth/register.php — staff account creation view (reserved for Phase 2 admin use).
 *
 * Receives:
 *   $errors — associative array of field validation errors
 *   $old    — repopulated input values ('name', 'email')
 *   $notice — optional informational status banner
 */
$firstError = '';
if (!empty($errors) && is_array($errors)) {
    $firstError = (string) reset($errors);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Create an account</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/login.css')) ?>">
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/register.css')) ?>">
</head>
<body>
    <main class="page">
        <section class="card register-card" aria-labelledby="register-title">
            <a class="brand" href="/login" aria-label="ALTSCOLLECT home">ALTSCOLLECT</a>

            <div class="intro">
                <p class="eyebrow">NO ACCOUNT?</p>
                <h1 id="register-title">Create your account here</h1>
                <p class="subtitle">Fill in your details to get started.</p>
            </div>

            <form class="login-form register-form" method="post" action="/register">
                <?= csrf_field() ?>

                <?php if ($notice !== ''): ?>
                    <p class="form-success" role="status"><?= e($notice) ?></p>
                <?php endif; ?>

                <?php if ($firstError !== ''): ?>
                    <p class="form-error" role="alert"><?= e($firstError) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="name">Full name</label>
                    <input id="name" name="name" type="text" placeholder="Your name" autocomplete="name" value="<?= e($old['name'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" value="<?= e($old['email'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="12" placeholder="Create a password (min. 12 characters)" autocomplete="new-password" required>
                </div>

                <div class="field">
                    <label for="confirm-password">Confirm password</label>
                    <input id="confirm-password" name="confirm-password" type="password" minlength="12" placeholder="Enter your password again" autocomplete="new-password" required>
                </div>

                <button class="submit-button" type="submit">Create account</button>
            </form>

            <p class="signup">Already have an account? <a class="text-link" href="/login">Sign in</a></p>
            <p class="signup signup--secondary">Meet <a class="text-link" href="/team">Our Development Team</a></p>
        </section>
    </main>
</body>
</html>
