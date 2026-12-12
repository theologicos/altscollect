<?php

use App\Core\Vite;

/**
 * auth/login.php — the sign-in page (the V for AuthController::loginForm()).
 *
 * Receives:
 *   $errors  — associative array of field validation errors
 *   $old     — repopulated input values
 *   $success — optional one-shot success message (e.g. after logout)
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
    <title>Sign in</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/login.css')) ?>">
</head>
<body>
    <main class="page">
        <section class="card" aria-labelledby="login-title">
            <a class="brand" href="/" aria-label="ALTSCOLLECT home">
                <span>ALTSCOLLECT</span>
            </a>

            <div class="intro">
                <p class="eyebrow">WELCOME USER</p>
                <h1 id="login-title">Sign in to your account</h1>
                <p class="subtitle">Enter your details below to continue.</p>
            </div>

            <form class="login-form" method="post" action="/login">
                <?= csrf_field() ?>

                <?php if ($success !== ''): ?>
                    <p class="form-success" role="status"><?= e($success) ?></p>
                <?php endif; ?>

                <?php if ($firstError !== ''): ?>
                    <p class="form-error" role="alert"><?= e($firstError) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        value="<?= e($old['email'] ?? '') ?>"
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

            <p class="signup">Need staff access? Contact your Fleet Administrator.</p>
            <p class="signup signup--secondary">Meet <a class="text-link" href="/team">Our Development Team</a></p>
        </section>
    </main>
</body>
</html>
