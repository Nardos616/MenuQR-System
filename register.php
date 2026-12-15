<?php
// ============================================================
// MenuQR - Customer Registration (public)
// Admin accounts are managed separately via admin/register.php
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/config/database.php';
    define('MENUQR_DB_LOADED', true);
}

// Already logged in — go to the right place
if (!empty($_SESSION['user_id'])) {
    header('Location: /user/dashboard.php');
    exit;
}
if (!empty($_SESSION['admin_id'])) {
    header('Location: /admin/dashboard.php');
    exit;
}

$errors  = [];
$success = '';

$formName  = '';
$formEmail = '';
$formPhone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $formName        = trim($_POST['full_name']       ?? '');
    $formEmail       = trim($_POST['email']           ?? '');
    $formPhone       = trim($_POST['phone']           ?? '');
    $password        = $_POST['password']             ?? '';
    $confirmPassword = $_POST['confirm_password']     ?? '';

    // Validate full name
    if ($formName === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($formName) > 100) {
        $errors['full_name'] = 'Name must be 100 characters or fewer.';
    }

    // Validate email
    if ($formEmail === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // Validate phone
    if ($formPhone === '') {
        $errors['phone'] = 'Phone number is required.';
    } elseif (strlen($formPhone) > 20) {
        $errors['phone'] = 'Phone number is too long.';
    }

    // Validate password
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    // Confirm password
    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Duplicate email check in users table
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$formEmail]);
        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    // Insert
    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt   = $pdo->prepare(
            "INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$formName, $formEmail, $formPhone, $hashed]);

        header('Location: /admin/login.php?registered=1');
        exit;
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
    <title>Create Account – MenuQR</title>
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
        <p>Create your account</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="/register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text"
                   id="full_name"
                   name="full_name"
                   value="<?= e($formName) ?>"
                   placeholder="Your full name"
                   autocomplete="name"
                   class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['full_name'])): ?>
                <span class="field-error"><?= e($errors['full_name']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email"
                   id="email"
                   name="email"
                   value="<?= e($formEmail) ?>"
                   placeholder="you@example.com"
                   autocomplete="email"
                   class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel"
                   id="phone"
                   name="phone"
                   value="<?= e($formPhone) ?>"
                   placeholder="+1 555 000 0000"
                   autocomplete="tel"
                   class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['phone'])): ?>
                <span class="field-error"><?= e($errors['phone']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password"
                   id="password"
                   name="password"
                   placeholder="Minimum 6 characters"
                   autocomplete="new-password"
                   class="<?= isset($errors['password']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['password'])): ?>
                <span class="field-error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   placeholder="Repeat your password"
                   autocomplete="new-password"
                   class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['confirm_password'])): ?>
                <span class="field-error"><?= e($errors['confirm_password']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary">Create Account</button>
    </form>

    <div class="auth-footer">
        Already have an account? <a href="/admin/login.php">Sign in</a>
    </div>

</div>

</body>
</html>
