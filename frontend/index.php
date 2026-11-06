<?php
/**
 * ALTSCOLLECT — Front door for the site root (GET /).
 *
 * Sends a fresh visitor to the sign-in page, and a signed-in user straight
 * to the fleet dashboard.
 *
 * TODO(backend): replace the session check with your real auth guard once
 * user accounts live in the database.
 */
session_start();

$signInPage = 'login/index.php';
$signedIn   = !empty($_SESSION['user_email']);

header('Location: ' . ($signedIn ? 'Dashboard/dashboard.php' : $signInPage));
exit;
