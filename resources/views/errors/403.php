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
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            min-width: 320px;
            margin: 0;
            font-family: "DM Sans", system-ui, -apple-system, sans-serif;
        }
        .forbidden-shell {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 20px 16px;
            background: var(--bg-canvas, #f3f5fb);
        }
        .forbidden-card {
            max-width: 460px;
            width: 100%;
            background: #ffffff;
            border: 1px solid var(--border, #e1e4ee);
            border-radius: 16px;
            padding: 32px 28px;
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
            font-size: clamp(21px, 5vw, 24px);
            color: var(--ink, #242a3c);
        }
        .forbidden-card p {
            margin: 0 0 24px;
            color: var(--ink-muted, #5d6478);
            line-height: 1.55;
            font-size: 14.5px;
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
            min-height: 44px;
            padding: 10px 20px;
            border-radius: 10px;
            background: #012b00;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        .forbidden-btn:hover {
            opacity: 0.92;
        }
        @media (max-width: 480px) {
            .forbidden-card {
                padding: 24px 18px;
            }
            .forbidden-btn {
                width: 100%;
            }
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
