<?php

// ============================================================
// MenuQR - Admin Logout
// Destroys the session completely and redirects to login.
// ============================================================

require_once __DIR__ . '/../config/auth.php';

// 1. Clear all session variables
$_SESSION = [];

// 2. Delete the session cookie from the browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,         // set expiry in the past to delete it
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Destroy the session on the server
session_destroy();

// 4. Send the user back to the login page
header('Location: /admin/login.php');
exit;
