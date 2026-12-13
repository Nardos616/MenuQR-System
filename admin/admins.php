<?php

// ============================================================
// MenuQR - Admin Account Page (read-only)
// Single-admin system. No creation or deletion allowed.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// Fetch the single admin account
$admins = $pdo->query(
    "SELECT id, username, email, created_at FROM admins ORDER BY created_at ASC"
)->fetchAll();

$activePage  = 'admins';
$topbarTitle = 'Admin Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Account – MenuQR</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Admin Account</h1>
                <p>This system has a single administrator account.</p>
            </div>
        </div>

        <!-- Info notice -->
        <div class="flash flash-warning" style="max-width:700px;">
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            Admin registration is permanently closed. Only one administrator is allowed.
            To update your credentials, use the <strong>Profile</strong> section in your account settings.
        </div>

        <!-- Admin account table -->
        <div class="content-card" style="max-width:700px; margin-top:1.5rem;">
            <div class="content-card-header">
                <h2>
                    <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                    Administrator
                </h2>
                <span class="card-badge"><?= count($admins) ?> account</span>
            </div>

            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Registered</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td>
                                <div class="cat-name">
                                    <?= e($admin['username']) ?>
                                    <?php if ((int)$admin['id'] === (int)$_SESSION['admin_id']): ?>
                                        <span style="font-size:.7rem; background:#eff6ff; color:#3b82f6; border:1px solid #bfdbfe; border-radius:999px; padding:.1rem .5rem; margin-left:.4rem; font-weight:700;">You</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="font-size:.85rem; color:var(--text-secondary);">
                                <?= e($admin['email']) ?>
                            </td>
                            <td style="font-size:.8rem; color:var(--text-muted);">
                                <?= date('M j, Y', strtotime($admin['created_at'])) ?>
                            </td>
                            <td>
                                <span class="badge badge-available">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg>
                                    Active
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
