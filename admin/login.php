<?php

// ============================================================
// MenuQR - Unified Login
// Admins and users share this login page.
// Routing is determined by which table holds the credentials.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Already logged in — route to the right dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: /admin/dashboard.php');
    exit;
}
if (!empty($_SESSION['user_id'])) {
    header('Location: /user/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {

        // --- Check admins table first ----------------------
        $stmt = $pdo->prepare(
            "SELECT id, username, password FROM admins WHERE email = ? LIMIT 1"
        );
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: /admin/dashboard.php');
            exit;
        }

        // --- Then check users table ------------------------
        $stmt = $pdo->prepare(
            "SELECT id, full_name, password FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            header('Location: /user/dashboard.php');
            exit;
        }

        // Neither matched — generic error (no hint which was wrong)
        $error = 'Invalid email or password. Please try again.';
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>!function(){var t=localStorage.getItem('menuqr-theme')||( window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In – MenuQR</title>
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>

<div class="auth-card">

    <div class="auth-header">
        <div class="auth-logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/>
            </svg>
        </div>
        <h1>MenuQR</h1>
        <p>Sign in to your account</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/admin/login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email"
                   id="email"
                   name="email"
                   value="<?= e($_POST['email'] ?? '') ?>"
                   placeholder="you@example.com"
                   autocomplete="email"
                   required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password"
                   id="password"
                   name="password"
                   placeholder="Enter your password"
                   autocomplete="current-password"
                   required>
        </div>

        <button type="submit" class="btn-primary">Sign In</button>
    </form>

    <!-- No registration link — single-admin system -->
    <div class="auth-footer">
        <a href="/admin/login.php" style="color:var(--text-muted); font-size:.8rem; text-decoration:none;">MenuQR Admin Panel</a>
    </div>

</div>

</body>
</html>
