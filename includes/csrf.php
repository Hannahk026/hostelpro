<?php
// includes/csrf.php
// Helpers for CSRF protection. Include this file in any page that has a POST form.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Returns the session's CSRF token, creating one the first time it is needed.
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Prints the hidden input to place inside every POST form.
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// Call at the top of any POST handler. Stops the request if the token is wrong.
function csrf_verify(): void {
    $sent = $_POST['csrf_token'] ?? '';
    $real = $_SESSION['csrf_token'] ?? '';

    if ($sent === '' || $real === '' || !hash_equals($real, $sent)) {
        http_response_code(403);
        exit('Invalid or missing security token. Please go back, refresh the page and try again.');
    }
}