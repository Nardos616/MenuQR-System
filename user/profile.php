<?php
// ============================================================
// MenuQR - Customer Profile
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}

if (empty($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$userId  = (int)$_SESSION['user_id'];

// Fetch current user record
$userStmt = $pdo->prepare("SELECT id, full_name, email, phone, created_at FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();
if (!$user) {
    session_destroy();
    header('Location: /admin/login.php');
    exit;
}

$flashSuccess = '';
$flashError   = '';
$profileErrors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {

        verifyCsrf();

        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email']     ?? '');
        $phone    = trim($_POST['phone']     ?? '');

        if ($fullName === '') {
            $profileErrors['full_name'] = 'Full name is required.';
        } elseif (strlen($fullName) > 100) {
            $profileErrors['full_name'] = 'Name must be 100 characters or fewer.';
        }
        if ($email === '') {
            $profileErrors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'Please enter a valid email address.';
        } else {
            $dupStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $dupStmt->execute([$email, $userId]);
            if ($dupStmt->fetch()) {
                $profileErrors['email'] = 'That email is already in use by another account.';
            }
        }
        if (strlen($phone) > 20) {
            $profileErrors['phone'] = 'Phone number is too long.';
        }

        if (empty($profileErrors)) {
            $upd = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
            $upd->execute([$fullName, $email, $phone, $userId]);

            $_SESSION['user_name'] = $fullName;

            // Refresh user record
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();

            $flashSuccess = 'Profile updated successfully.';
        }

    } elseif ($action === 'change_password') {

        verifyCsrf();

        $currentPw  = $_POST['current_password'] ?? '';
        $newPw      = $_POST['new_password']      ?? '';
        $confirmPw  = $_POST['confirm_password']  ?? '';

        if ($currentPw === '') {
            $passwordErrors['current_password'] = 'Current password is required.';
        }
        if ($newPw === '') {
            $passwordErrors['new_password'] = 'New password is required.';
        } elseif (strlen($newPw) < 6) {
            $passwordErrors['new_password'] = 'New password must be at least 6 characters.';
        }
        if ($confirmPw === '') {
            $passwordErrors['confirm_password'] = 'Please confirm your new password.';
        } elseif ($newPw !== $confirmPw) {
            $passwordErrors['confirm_password'] = 'Passwords do not match.';
        }

        if (empty($passwordErrors)) {
            $pwStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $pwStmt->execute([$userId]);
            $stored = $pwStmt->fetchColumn();

            if (!password_verify($currentPw, $stored)) {
                $passwordErrors['current_password'] = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPw, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$newHash, $userId]);
                $flashSuccess = 'Password changed successfully.';
            }
        }
    }
}

$csrfToken = csrfToken();
$initial   = mb_strtoupper(mb_substr($user['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>My Profile</h1>
    <p>View and update your account information.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/dashboard.php">Dashboard</a>
        <span class="breadcrumb-sep">›</span>
        <span>Profile</span>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-error"><?= e($flashError) ?></div>
    <?php endif; ?>

    <div class="profile-layout">
        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-avatar-box">
                <div class="profile-avatar-circle"><?= e($initial) ?></div>
                <h3><?= e($user['full_name']) ?></h3>
                <p><?= e($user['email']) ?></p>
            </div>
            <nav class="profile-nav">
                <a href="/user/dashboard.php" class="profile-nav-item">
                    <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                    Dashboard
                </a>
                <a href="/user/profile.php" class="profile-nav-item active">
                    <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    My Profile
                </a>
                <a href="/user/orders.php" class="profile-nav-item">
                    <svg viewBox="0 0 24 24"><path d="M20 6h-2.18c.07-.44.18-.88.18-1.33C18 2.98 15.68.75 13.25.75c-1.47 0-2.74.68-3.59 1.72L9 3.4l-.66-.93C7.49 1.43 6.22.75 4.75.75 2.32.75 0 2.98 0 4.67 0 5.12.11 5.56.18 6H0v2h20V6zm-9.5-3.17c.44-.58 1.11-.96 1.75-.96C13.5 1.87 15 3.19 15 4.67c0 .28-.06.59-.16.83h-5.19l.85-2.67zm-6.75-.96c.64 0 1.31.38 1.75.96l.85 2.67H2.16C2.06 5.26 2 4.95 2 4.67 2 3.19 3.5 1.87 4.75 1.87zM1 22h22v-2H1v2zm19-14H2v10h18V8z"/></svg>
                    My Orders
                </a>
                <a href="/user/favorites.php" class="profile-nav-item">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    Favorites
                </a>
            </nav>
        </div>

        <!-- Compact Account Summary (no scrolling needed) -->
        <div class="profile-panel">
            <h3>Account Overview</h3>

            <div class="profile-summary-grid">
                <div class="profile-info-tile">
                    <div class="profile-info-label">Full Name</div>
                    <div class="profile-info-value"><?= e($user['full_name']) ?></div>
                </div>
                <div class="profile-info-tile">
                    <div class="profile-info-label">Email Address</div>
                    <div class="profile-info-value"><?= e($user['email']) ?></div>
                </div>
                <div class="profile-info-tile">
                    <div class="profile-info-label">Phone Number</div>
                    <div class="profile-info-value"><?= !empty($user['phone']) ? e($user['phone']) : '<span style="color:var(--text-muted);font-weight:500;">Not set</span>' ?></div>
                </div>
                <div class="profile-info-tile">
                    <div class="profile-info-label">Member Since</div>
                    <div class="profile-info-value"><?= e(date('F j, Y', strtotime($user['created_at']))) ?></div>
                </div>
            </div>

            <div class="profile-action-row">
                <button type="button" class="btn btn-primary" onclick="openProfileModal('edit')">Edit Profile</button>
                <button type="button" class="btn btn-secondary" onclick="openProfileModal('password')">Change Password</button>
            </div>
        </div>
    </div>
</div>

<!-- Large Independent Edit Profile & Password Popup Card -->
<?php
$autoOpenPane = '';
if (!empty($profileErrors)) $autoOpenPane = 'edit';
elseif (!empty($passwordErrors)) $autoOpenPane = 'password';
?>
<div class="profile-modal-backdrop <?= $autoOpenPane !== '' ? 'open' : '' ?>" id="profileModal"
     role="dialog" aria-modal="true" aria-labelledby="profileModalTitle"
     onclick="if(event.target===this)closeProfileModal()">
    <div class="profile-modal-card">
        <div class="profile-modal-head">
            <button type="button" class="profile-back-btn" onclick="closeProfileModal()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                Back
            </button>
            <h2 class="profile-modal-title" id="profileModalTitle">
                <?= $autoOpenPane === 'password' ? 'Change Password' : 'Edit Profile' ?>
            </h2>
        </div>

        <div class="profile-modal-body">
            <div class="profile-modal-tabs" role="tablist">
                <button type="button" class="profile-tab-btn <?= $autoOpenPane !== 'password' ? 'active' : '' ?>"
                        id="tabEditBtn" onclick="switchProfilePane('edit')">Personal Information</button>
                <button type="button" class="profile-tab-btn <?= $autoOpenPane === 'password' ? 'active' : '' ?>"
                        id="tabPasswordBtn" onclick="switchProfilePane('password')">Change Password</button>
            </div>

            <!-- Edit Profile pane -->
            <div class="profile-modal-pane" id="paneEdit" <?= $autoOpenPane === 'password' ? 'hidden' : '' ?>>
                <?php if (!empty($profileErrors)): ?>
                    <div class="alert alert-error">
                        <ul><?php foreach ($profileErrors as $e_): ?><li><?= e($e_) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/user/profile.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name"
                               class="form-control <?= isset($profileErrors['full_name']) ? 'input-error' : '' ?>"
                               value="<?= e($user['full_name']) ?>">
                        <?php if (isset($profileErrors['full_name'])): ?>
                            <span class="field-error"><?= e($profileErrors['full_name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email"
                               class="form-control <?= isset($profileErrors['email']) ? 'input-error' : '' ?>"
                               value="<?= e($user['email']) ?>">
                        <?php if (isset($profileErrors['email'])): ?>
                            <span class="field-error"><?= e($profileErrors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone"
                               class="form-control <?= isset($profileErrors['phone']) ? 'input-error' : '' ?>"
                               value="<?= e($user['phone'] ?? '') ?>">
                        <?php if (isset($profileErrors['phone'])): ?>
                            <span class="field-error"><?= e($profileErrors['phone']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="profile-modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeProfileModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>

            <!-- Change Password pane -->
            <div class="profile-modal-pane" id="panePassword" <?= $autoOpenPane === 'password' ? '' : 'hidden' ?>>
                <?php if (!empty($passwordErrors)): ?>
                    <div class="alert alert-error">
                        <ul><?php foreach ($passwordErrors as $e_): ?><li><?= e($e_) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/user/profile.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password"
                               class="form-control <?= isset($passwordErrors['current_password']) ? 'input-error' : '' ?>"
                               placeholder="Enter current password">
                        <?php if (isset($passwordErrors['current_password'])): ?>
                            <span class="field-error"><?= e($passwordErrors['current_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password"
                               class="form-control <?= isset($passwordErrors['new_password']) ? 'input-error' : '' ?>"
                               placeholder="Minimum 6 characters">
                        <?php if (isset($passwordErrors['new_password'])): ?>
                            <span class="field-error"><?= e($passwordErrors['new_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="form-control <?= isset($passwordErrors['confirm_password']) ? 'input-error' : '' ?>"
                               placeholder="Repeat new password">
                        <?php if (isset($passwordErrors['confirm_password'])): ?>
                            <span class="field-error"><?= e($passwordErrors['confirm_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="profile-modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeProfileModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var modal     = document.getElementById('profileModal');
    var titleEl   = document.getElementById('profileModalTitle');
    var paneEdit  = document.getElementById('paneEdit');
    var panePw    = document.getElementById('panePassword');
    var tabEdit   = document.getElementById('tabEditBtn');
    var tabPw     = document.getElementById('tabPasswordBtn');

    window.switchProfilePane = function(pane) {
        var isPw = pane === 'password';
        paneEdit.hidden = isPw;
        panePw.hidden   = !isPw;
        tabEdit.classList.toggle('active', !isPw);
        tabPw.classList.toggle('active', isPw);
        titleEl.textContent = isPw ? 'Change Password' : 'Edit Profile';
    };

    window.openProfileModal = function(pane) {
        window.switchProfilePane(pane || 'edit');
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    };

    window.closeProfileModal = function() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) {
            window.closeProfileModal();
        }
    });
    <?php if ($autoOpenPane !== ''): ?>
    document.body.style.overflow = 'hidden';
    <?php endif; ?>
})();
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
