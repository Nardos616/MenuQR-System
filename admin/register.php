<?php

// ============================================================
// MenuQR - Public Admin Registration
// Open until exactly 3 administrator accounts exist.
// After that, registration is closed automatically.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Maximum number of accounts that can be created via public registration
define('MAX_PUBLIC_ADMINS', 3);

// Count current admins
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();

// Close registration once the limit is reached
if ($adminCount >= MAX_PUBLIC_ADMINS) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Registration Closed – MenuQR</title>
        <link rel="stylesheet" href="/assets/css/auth.css">
    </head>
    <body>
        <div class="auth-card">
            <div class="auth-header">
                <h1>Registration Closed</h1>
                <p>The maximum number of administrator accounts has been reached.</p>
            </div>
            <div class="alert alert-warning">
                Public admin registration is now disabled.
                Please <a href="/admin/login.php">log in</a> instead.
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// --- Handle form submission --------------------------------
$errors  = [];
$success = '';

// Carry input values back to the form on validation failure
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $username        = trim($_POST['username']        ?? '');
    $email           = trim($_POST['email']           ?? '');
    $password        = $_POST['password']             ?? '';
    $confirmPassword = $_POST['confirm_password']     ?? '';

    // Validate username
    if ($username === '') {
        $errors['username'] = 'Username is required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors['username'] = 'Username must be between 3 and 50 characters.';
    }

    // Validate email
    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // Validate password
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    // Confirm password
    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Check for duplicate email
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    // Insert inside a transaction with a re-check to prevent race conditions
    // (two people submitting simultaneously when count was 2)
    if (empty($errors)) {
        $pdo->beginTransaction();

        try {
            // Re-count with a row lock inside the transaction
            $countStmt = $pdo->query("SELECT COUNT(*) FROM admins FOR UPDATE");
            $currentCount = (int) $countStmt->fetchColumn();

            if ($currentCount >= MAX_PUBLIC_ADMINS) {
                // Another request slipped in just before — roll back and refuse
                $pdo->rollBack();
                $errors['general'] = 'Registration closed. The maximum number of admin accounts has been reached.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $pdo->prepare(
                    "INSERT INTO admins (username, email, password) VALUES (?, ?, ?)"
                );
                $stmt->execute([$username, $email, $hashedPassword]);
                $pdo->commit();

                $success  = 'Admin account created successfully. You can now log in.';
                $username = '';
                $email    = '';
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Admin registration error: ' . $e->getMessage());
            $errors['general'] = 'Registration failed due to a server error. Please try again.';
        }
    }
}

$csrfToken        = csrfToken();
$remainingSlots   = MAX_PUBLIC_ADMINS - $adminCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration – MenuQR</title>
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
        <p>Create an administrator account
            <?php if ($remainingSlots > 1): ?>
                <span style="font-size:.75rem; color:#6b7280; display:block; margin-top:.2rem;">
                    <?= $remainingSlots ?> registration slot<?= $remainingSlots !== 1 ? 's' : '' ?> remaining
                </span>
            <?php elseif ($remainingSlots === 1): ?>
                <span style="font-size:.75rem; color:#e94560; display:block; margin-top:.2rem;">
                    Last registration slot available
                </span>
            <?php endif; ?>
        </p>
    </div>

    <!-- Success -->
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= e($success) ?>
            &nbsp;<a href="/admin/login.php">Go to Login →</a>
        </div>
    <?php endif; ?>

    <!-- Errors -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php if (isset($errors['general'])): ?>
                <?= e($errors['general']) ?>
            <?php else: ?>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Form (hidden after success) -->
    <?php if (!$success): ?>
    <form method="POST" action="/admin/register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="<?= e($username) ?>"
                   placeholder="Enter username"
                   autocomplete="username"
                   class="<?= isset($errors['username']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['username'])): ?>
                <span class="field-error"><?= e($errors['username']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   value="<?= e($email) ?>"
                   placeholder="admin@example.com"
                   autocomplete="email"
                   class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Minimum 8 characters"
                   autocomplete="new-password"
                   class="<?= isset($errors['password']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['password'])): ?>
                <span class="field-error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Repeat your password"
                   autocomplete="new-password"
                   class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>">
            <?php if (isset($errors['confirm_password'])): ?>
                <span class="field-error"><?= e($errors['confirm_password']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary">Create Admin Account</button>
    </form>
    <?php endif; ?>

    <div class="auth-footer">
        Already have an account? <a href="/admin/login.php">Log in</a>
    </div>

</div>

</body>
</html>
