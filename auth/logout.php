<?php
// auth/logout.php
session_start();

// Clear all session data
$_SESSION = [];

// Also expire the session cookie in the browser
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Destroy the session on the server
session_destroy();

// Send everyone back to the landing page, where they choose how to log in
header("Location: ../index.php");
exit;