<?php

// ============================================================
// MenuQR - Session & Authentication Helper
// Include this file at the top of every protected admin page.
// ============================================================

// Start the session if one is not already active.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require the user to be logged in.
 * If the session does not contain a valid admin ID, redirect
 * to the login page immediately.
 */
function requireLogin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

/**
 * Generate a CSRF token and store it in the session.
 * Returns the existing token if one already exists for this session.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify that the CSRF token submitted with a form matches
 * the one stored in the session.
 * Exits with a 403 response if the token is missing or invalid.
 */
function verifyCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $stored    = $_SESSION['csrf_token'] ?? '';

    if (!$submitted || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        die('Invalid or missing CSRF token. Please go back and try again.');
    }
}

/**
 * Sanitize a string value for safe HTML output.
 * Always use this before echoing user-supplied data.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
