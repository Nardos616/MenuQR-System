<?php

// ============================================================
// MenuQR - Admin Login
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// If the admin is already logged in, send them to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token
    verifyCsrf();

    // 2. Collect inputs
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    // 3. Basic presence check
    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {
        // 4. Look up the admin by email
        $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        // 5. Verify the password against the stored hash
        if ($admin && password_verify($password, $admin['password'])) {
            // Regenerate session ID to prevent session fixation attacks
            session_regenerate_id(true);

            // Store only minimal, non-sensitive data in the session
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];

            // Redirect to the dashboard
            header('Location: /admin/dashboard.php');
            exit;
        } else {
            // Use a generic message — do not reveal whether the email or
            // password was wrong (prevents user enumeration).
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – MenuQR</title>
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>

<div class="auth-card">

    <!-- Header -->
    <div class="auth-header">
        <div class="auth-logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/>
            </svg>
        </div>
        <h1>MenuQR</h1>
        <p>Sign in to the admin panel</p>
    </div>

    <!-- Error message -->
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- Login form -->
    <form method="POST" action="/admin/login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <!-- Email -->
        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($_POST['email'] ?? '') ?>"
                placeholder="admin@example.com"
                autocomplete="email"
                required
            >
        </div>

        <!-- Password -->
        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit" class="btn-primary">Sign In</button>
    </form>

    <div class="auth-footer">
        No account yet? <a href="/admin/register.php">Create admin account</a>
    </div>

</div>

</body>
</html>
