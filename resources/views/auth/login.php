<?php
/**
 * auth/login.php — the sign-in page (the V for LoginController::index()).
 *
 * Receives (extracted by Controller::view()):
 *   $errorMessage — server-side validation text ('' on a fresh visit)
 *   $emailValue   — the typed email, repopulated after a failed attempt
 *
 * The form POSTs to /login (LoginController::authenticate()); helper
 * functions e() come from app/helpers.php, loaded by bootstrap/app.php.
 *
 * Moved from frontend/login/index.php — the only changes are the asset
 * paths (now served from /assets/...), the favicon path and the two links.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Sign in</title>
    <link rel="stylesheet" href="/assets/css/login.css">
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

            <p class="signup">Don't have an account? <a class="text-link" href="/register">Create one</a></p>
            <p class="signup signup--secondary">Meet <a class="text-link" href="/team">Our Development Team</a></p>
        </section>
    </main>
</body>
</html>
