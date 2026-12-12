<?php
$homePath  = $homePath ?? '/dashboard';
$roleLabel = $roleLabel ?? 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden — ALTSCOLLECT</title>
    <?= \App\Core\Vite::tags('resources/css/app.css') ?>
    <style>
        .forbidden-shell {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--bg-canvas, #f6f7f9);
        }
        .forbidden-card {
            max-width: 460px;
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--border, #e5e7eb);
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
        .forbidden-code {
            display: inline-block;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #b45309;
            background: #fef3c7;
            padding: 6px 12px;
            border-radius: 999px;
            margin-bottom: 16px;
        }
        .forbidden-card h1 {
            margin: 0 0 10px;
            font-size: 24px;
            color: var(--ink, #111827);
        }
        .forbidden-card p {
            margin: 0 0 24px;
            color: var(--ink-muted, #4b5563);
            line-height: 1.55;
            font-size: 15px;
        }
        .forbidden-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .forbidden-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 10px;
            background: #111827;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        .forbidden-btn:hover {
            opacity: 0.92;
        }
    </style>
</head>
<body>
    <main class="forbidden-shell">
        <section class="forbidden-card" aria-labelledby="forbidden-title">
            <span class="forbidden-code">403 · Access Restricted</span>
            <h1 id="forbidden-title">Permission Required</h1>
            <p>
                Your current role (<strong><?= e($roleLabel) ?></strong>) does not have permission to open this page.
            </p>
            <div class="forbidden-actions">
                <a class="forbidden-btn" href="<?= e($homePath) ?>">Return to Workspace</a>
            </div>
        </section>
    </main>
</body>
</html>
