<?php

// ============================================================
// MenuQR - Admin Account Management
// Allows logged-in admins to view, create, and delete admin accounts.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$loggedInId = (int) $_SESSION['admin_id'];

$errors  = [];
$success = '';

// --- Handle Create Admin form submission ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {

    verifyCsrf();

    $newUsername        = trim($_POST['username']        ?? '');
    $newEmail           = trim($_POST['email']           ?? '');
    $newPassword        = $_POST['password']             ?? '';
    $newConfirm         = $_POST['confirm_password']     ?? '';

    // Validate
    if ($newUsername === '') {
        $errors['username'] = 'Username is required.';
    } elseif (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
        $errors['username'] = 'Username must be between 3 and 50 characters.';
    }

    if ($newEmail === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($newPassword === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($newPassword) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if ($newConfirm === '') {
        $errors['confirm_password'] = 'Please confirm the password.';
    } elseif ($newPassword !== $newConfirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Duplicate email check
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
        $stmt->execute([$newEmail]);
        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt   = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$newUsername, $newEmail, $hashed]);

        $success = 'Admin account for <strong>' . e($newUsername) . '</strong> was created successfully.';
    }
}

// --- Handle Delete admin POST ----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {

    verifyCsrf();

    $deleteId = (int) ($_POST['delete_id'] ?? 0);

    if ($deleteId <= 0) {
        $deleteError = 'Invalid account.';
    } elseif ($deleteId === $loggedInId) {
        // Prevent self-deletion
        $deleteError = 'You cannot delete your own account.';
    } else {
        // Confirm it exists before deleting
        $chk = $pdo->prepare("SELECT id FROM admins WHERE id = ? LIMIT 1");
        $chk->execute([$deleteId]);
        if (!$chk->fetch()) {
            $deleteError = 'Admin account not found.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$deleteId]);
            $deleteSuccess = 'Admin account deleted successfully.';
        }
    }

    // Redirect to clear the POST and show flash via GET
    if (isset($deleteSuccess)) {
        header('Location: /admin/admins.php?msg=deleted');
    } else {
        header('Location: /admin/admins.php?error=' . urlencode($deleteError ?? 'unknown'));
    }
    exit;
}

// --- Fetch flash from redirect ----------------------------
$flashMsg  = '';
$flashType = 'flash-success';

if (!empty($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $flashMsg = 'Admin account deleted successfully.';
}
if (!empty($_GET['error'])) {
    $flashType = 'flash-error';
    $flashMsg  = e(urldecode($_GET['error']));
}

// --- Fetch all admin accounts ----------------------------
$admins = $pdo->query(
    "SELECT id, username, email, created_at FROM admins ORDER BY created_at ASC"
)->fetchAll();

$csrfToken   = csrfToken();
$activePage  = 'admins';
$topbarTitle = 'Admin Accounts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Accounts – MenuQR</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Admin Accounts</h1>
                <p>Manage who has access to this admin panel.</p>
            </div>
        </div>

        <!-- Flash from delete redirect -->
        <?php if ($flashMsg): ?>
            <div class="flash <?= $flashType ?>" style="max-width:900px;">
                <svg viewBox="0 0 24 24">
                    <?php if ($flashType === 'flash-success'): ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    <?php else: ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    <?php endif; ?>
                </svg>
                <?= $flashMsg ?>
            </div>
        <?php endif; ?>

        <!-- Create-admin success -->
        <?php if ($success): ?>
            <div class="flash flash-success" style="max-width:900px;">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- Create-admin errors -->
        <?php if (!empty($errors)): ?>
            <div class="flash flash-error" style="max-width:900px;">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                <div>Please fix the errors below.</div>
            </div>
        <?php endif; ?>

        <div class="cat-layout-grid" style="max-width:900px;">

            <!-- ── Admin accounts table ──────────────────── -->
            <div class="content-card">
                <div class="content-card-header">
                    <h2>
                        <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                        All Administrators
                    </h2>
                    <span class="card-badge"><?= count($admins) ?> total</span>
                </div>

                <div class="data-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $i => $admin): ?>
                            <tr>
                                <td style="color:var(--text-muted); font-size:.8rem;"><?= $i + 1 ?></td>
                                <td>
                                    <div class="cat-name">
                                        <?= e($admin['username']) ?>
                                        <?php if ((int) $admin['id'] === $loggedInId): ?>
                                            <span style="font-size:.7rem; background:#eff6ff; color:#3b82f6; border:1px solid #bfdbfe; border-radius:999px; padding:.1rem .5rem; margin-left:.4rem; font-weight:700;">You</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="font-size:.85rem; color:var(--text-secondary);"><?= e($admin['email']) ?></td>
                                <td style="font-size:.8rem; color:var(--text-muted);">
                                    <?= date('M j, Y', strtotime($admin['created_at'])) ?>
                                </td>
                                <td>
                                    <?php if ((int) $admin['id'] !== $loggedInId): ?>
                                        <!-- Delete button — triggers confirmation modal -->
                                        <button type="button"
                                                class="btn btn-danger btn-sm"
                                                onclick="confirmDelete(<?= (int) $admin['id'] ?>, '<?= e(addslashes($admin['username'])) ?>')">
                                            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                            Delete
                                        </button>
                                    <?php else: ?>
                                        <span style="font-size:.78rem; color:var(--text-muted); font-style:italic;">Current session</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ── Create new admin form ─────────────────── -->
            <div class="form-card">
                <div class="form-card-header">
                    <svg viewBox="0 0 24 24"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    <h2>Create New Admin</h2>
                </div>
                <div class="form-card-body">
                    <form method="POST" action="/admin/admins.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action"     value="create">

                        <div class="field">
                            <label for="username">Username <span style="color:var(--brand-accent)">*</span></label>
                            <input type="text" id="username" name="username"
                                   value="<?= e($_POST['username'] ?? '') ?>"
                                   placeholder="Enter username"
                                   maxlength="50"
                                   class="<?= isset($errors['username']) ? 'input-error' : '' ?>">
                            <?php if (isset($errors['username'])): ?>
                                <span class="field-error"><?= e($errors['username']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="email">Email Address <span style="color:var(--brand-accent)">*</span></label>
                            <input type="email" id="email" name="email"
                                   value="<?= e($_POST['email'] ?? '') ?>"
                                   placeholder="admin@example.com"
                                   class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
                            <?php if (isset($errors['email'])): ?>
                                <span class="field-error"><?= e($errors['email']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="password">Password <span style="color:var(--brand-accent)">*</span></label>
                            <input type="password" id="password" name="password"
                                   placeholder="Minimum 8 characters"
                                   class="<?= isset($errors['password']) ? 'input-error' : '' ?>">
                            <?php if (isset($errors['password'])): ?>
                                <span class="field-error"><?= e($errors['password']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="confirm_password">Confirm Password <span style="color:var(--brand-accent)">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password"
                                   placeholder="Repeat the password"
                                   class="<?= isset($errors['confirm_password']) ? 'input-error' : '' ?>">
                            <?php if (isset($errors['confirm_password'])): ?>
                                <span class="field-error"><?= e($errors['confirm_password']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg viewBox="0 0 24 24"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                                Create Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div><!-- /cat-layout-grid -->

    </main>
</div>

<!-- Delete confirmation modal -->
<div class="modal-backdrop" id="deleteModal">
    <div class="modal">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
        </div>
        <h3>Delete Admin Account?</h3>
        <p id="deleteMsg">This action cannot be undone.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
            <form id="deleteForm" method="POST" action="/admin/admins.php" style="display:inline;">
                <input type="hidden" name="csrf_token"  value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action"      value="delete">
                <input type="hidden" name="delete_id"   id="deleteId">
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
<script>
function confirmDelete(id, name) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteMsg').innerHTML =
        'Are you sure you want to permanently delete the account for <strong>"' + name + '"</strong>?';
    document.getElementById('deleteModal').classList.add('active');
}
function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
}
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

</body>
</html>
