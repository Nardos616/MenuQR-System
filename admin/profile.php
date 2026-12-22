<?php
// ============================================================
// MenuQR - Admin Profile Management
// Compact overview + large independent popup card (with Back)
// for updating username/email and changing password.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$adminId = (int)$_SESSION['admin_id'];

$adminStmt = $pdo->prepare("SELECT id, username, email, created_at FROM admins WHERE id = ? LIMIT 1");
$adminStmt->execute([$adminId]);
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header('Location: /admin/login.php');
    exit;
}

$flashSuccess   = '';
$profileErrors  = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    verifyCsrf();

    if ($action === 'update_profile') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');

        if ($username === '') {
            $profileErrors['username'] = 'Username is required.';
        } elseif (strlen($username) > 50) {
            $profileErrors['username'] = 'Username must be 50 characters or fewer.';
        }

        if ($email === '') {
            $profileErrors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'Please enter a valid email address.';
        } else {
            $dupStmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ? LIMIT 1");
            $dupStmt->execute([$email, $adminId]);
            if ($dupStmt->fetch()) {
                $profileErrors['email'] = 'That email address is already in use.';
            }
        }

        if (empty($profileErrors)) {
            $upd = $pdo->prepare("UPDATE admins SET username = ?, email = ? WHERE id = ?");
            $upd->execute([$username, $email, $adminId]);
            $_SESSION['admin_username'] = $username;

            $adminStmt->execute([$adminId]);
            $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
            $flashSuccess = 'Profile updated successfully.';
        }
    } elseif ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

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
            $pwStmt = $pdo->prepare("SELECT password FROM admins WHERE id = ? LIMIT 1");
            $pwStmt->execute([$adminId]);
            $storedHash = $pwStmt->fetchColumn();

            if (!$storedHash || !password_verify($currentPw, $storedHash)) {
                $passwordErrors['current_password'] = 'Current password is incorrect.';
            } else {
                $newHash = password_hash($newPw, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                $upd->execute([$newHash, $adminId]);
                $flashSuccess = 'Password changed successfully.';
            }
        }
    }
}

$activePage   = 'profile';
$topbarTitle  = 'My Profile';
$csrfToken    = csrfToken();
$initial      = strtoupper(mb_substr($admin['username'], 0, 1));
$autoOpenPane = '';
if (!empty($profileErrors)) $autoOpenPane = 'edit';
elseif (!empty($passwordErrors)) $autoOpenPane = 'password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .ap-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            padding: 1.75rem;
            max-width: 760px;
        }
        .ap-header {
            display: flex;
            align-items: center;
            gap: 1.1rem;
            padding-bottom: 1.35rem;
            margin-bottom: 1.35rem;
            border-bottom: 1px solid var(--border);
        }
        .ap-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--brand-accent);
            color: #ffffff;
            font-size: 1.45rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ap-header h2 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: .15rem;
        }
        .ap-header p {
            font-size: .86rem;
            color: var(--text-secondary);
        }
        .ap-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .95rem;
            margin-bottom: 1.5rem;
        }
        .ap-tile {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: .9rem 1rem;
        }
        .ap-label {
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--text-muted);
            margin-bottom: .25rem;
        }
        .ap-val {
            font-size: .95rem;
            font-weight: 600;
            color: var(--text-primary);
            word-break: break-word;
        }
        .ap-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
        }

        /* Large independent popup card */
        .ap-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 400;
            background: rgba(15, 23, 42, 0.42);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            overflow-y: auto;
        }
        .ap-modal-backdrop.open { display: flex; }
        .ap-modal-card {
            width: 100%;
            max-width: 640px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 24px 64px rgba(15, 23, 42, 0.18);
            overflow: hidden;
        }
        .ap-modal-head {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.1rem 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
        }
        .ap-back-btn {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .42rem .9rem;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-primary);
            font-family: inherit;
            font-size: .84rem;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .15s, color .15s, background .15s;
        }
        .ap-back-btn:hover {
            border-color: var(--brand-accent);
            color: var(--brand-accent);
            background: #fff1f2;
        }
        .ap-back-btn svg { width: 16px; height: 16px; fill: currentColor; }
        .ap-modal-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--text-primary);
        }
        .ap-modal-body { padding: 1.5rem 1.75rem 1.75rem; }
        .ap-tabs {
            display: flex;
            gap: .5rem;
            padding-bottom: .8rem;
            margin-bottom: 1.25rem;
            border-bottom: 1px solid var(--border);
        }
        .ap-tab {
            padding: .42rem .95rem;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-secondary);
            font-family: inherit;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
        }
        .ap-tab.active {
            background: var(--brand-accent);
            border-color: var(--brand-accent);
            color: #ffffff;
        }
        .ap-pane[hidden] { display: none; }
        .ap-field { margin-bottom: 1rem; }
        .ap-field label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: .35rem;
        }
        .ap-field input {
            width: 100%;
            height: 40px;
            padding: 0 .85rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: .9rem;
            color: var(--text-primary);
            background: #ffffff;
            outline: none;
        }
        .ap-field input:focus {
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 3px rgba(233, 69, 96, .10);
        }
        .ap-err {
            display: block;
            font-size: .78rem;
            color: #dc2626;
            margin-top: .25rem;
        }
        .ap-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: .7rem;
            margin-top: 1.35rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }
        @media (max-width: 600px) {
            .ap-grid { grid-template-columns: 1fr; }
            .ap-modal-body { padding: 1.25rem; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <?php if ($flashSuccess !== ''): ?>
            <div class="flash flash-success" style="max-width:760px;margin-bottom:1.1rem;">
                <?= e($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <div class="ap-card">
            <div style="margin-bottom:1.1rem;">
                <a href="/admin/dashboard.php" class="ap-back-btn" style="text-decoration:none;">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                    Back to Dashboard
                </a>
            </div>
            <div class="ap-header">
                <div class="ap-avatar"><?= e($initial) ?></div>
                <div>
                    <h2><?= e($admin['username']) ?></h2>
                    <p>Administrator · <?= e($admin['email']) ?></p>
                </div>
            </div>

            <div class="ap-grid">
                <div class="ap-tile">
                    <div class="ap-label">Username</div>
                    <div class="ap-val"><?= e($admin['username']) ?></div>
                </div>
                <div class="ap-tile">
                    <div class="ap-label">Email Address</div>
                    <div class="ap-val"><?= e($admin['email']) ?></div>
                </div>
                <div class="ap-tile">
                    <div class="ap-label">Role</div>
                    <div class="ap-val">Administrator</div>
                </div>
                <div class="ap-tile">
                    <div class="ap-label">Registered</div>
                    <div class="ap-val"><?= e(date('F j, Y', strtotime($admin['created_at']))) ?></div>
                </div>
            </div>

            <div class="ap-actions">
                <button type="button" class="btn btn-primary" onclick="openAdminProfileModal('edit')">Edit Profile</button>
                <button type="button" class="btn btn-secondary" onclick="openAdminProfileModal('password')">Change Password</button>
            </div>
        </div>

    </main>
</div>

<!-- Large Independent Admin Edit Profile & Password Popup Card -->
<div class="ap-modal-backdrop <?= $autoOpenPane !== '' ? 'open' : '' ?>" id="adminProfileModal"
     role="dialog" aria-modal="true" aria-labelledby="apModalTitle"
     onclick="if(event.target===this)closeAdminProfileModal()">
    <div class="ap-modal-card">
        <div class="ap-modal-head">
            <button type="button" class="ap-back-btn" onclick="closeAdminProfileModal()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                Back
            </button>
            <h2 class="ap-modal-title" id="apModalTitle">
                <?= $autoOpenPane === 'password' ? 'Change Password' : 'Edit Profile' ?>
            </h2>
        </div>

        <div class="ap-modal-body">
            <div class="ap-tabs" role="tablist">
                <button type="button" class="ap-tab <?= $autoOpenPane !== 'password' ? 'active' : '' ?>"
                        id="apTabEdit" onclick="switchAdminPane('edit')">Profile Details</button>
                <button type="button" class="ap-tab <?= $autoOpenPane === 'password' ? 'active' : '' ?>"
                        id="apTabPw" onclick="switchAdminPane('password')">Change Password</button>
            </div>

            <div class="ap-pane" id="apPaneEdit" <?= $autoOpenPane === 'password' ? 'hidden' : '' ?>>
                <form method="POST" action="/admin/profile.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="ap-field">
                        <label for="ap_username">Username</label>
                        <input type="text" id="ap_username" name="username" maxlength="50"
                               value="<?= e($admin['username']) ?>" required>
                        <?php if (isset($profileErrors['username'])): ?>
                            <span class="ap-err"><?= e($profileErrors['username']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ap-field">
                        <label for="ap_email">Email Address</label>
                        <input type="email" id="ap_email" name="email" maxlength="100"
                               value="<?= e($admin['email']) ?>" required>
                        <?php if (isset($profileErrors['email'])): ?>
                            <span class="ap-err"><?= e($profileErrors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ap-modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeAdminProfileModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>

            <div class="ap-pane" id="apPanePw" <?= $autoOpenPane === 'password' ? '' : 'hidden' ?>>
                <form method="POST" action="/admin/profile.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="ap-field">
                        <label for="ap_cur_pw">Current Password</label>
                        <input type="password" id="ap_cur_pw" name="current_password" placeholder="Enter current password" required>
                        <?php if (isset($passwordErrors['current_password'])): ?>
                            <span class="ap-err"><?= e($passwordErrors['current_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ap-field">
                        <label for="ap_new_pw">New Password</label>
                        <input type="password" id="ap_new_pw" name="new_password" placeholder="Minimum 6 characters" required>
                        <?php if (isset($passwordErrors['new_password'])): ?>
                            <span class="ap-err"><?= e($passwordErrors['new_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ap-field">
                        <label for="ap_cfm_pw">Confirm New Password</label>
                        <input type="password" id="ap_cfm_pw" name="confirm_password" placeholder="Repeat new password" required>
                        <?php if (isset($passwordErrors['confirm_password'])): ?>
                            <span class="ap-err"><?= e($passwordErrors['confirm_password']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="ap-modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeAdminProfileModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal    = document.getElementById('adminProfileModal');
    var titleEl  = document.getElementById('apModalTitle');
    var paneEdit = document.getElementById('apPaneEdit');
    var panePw   = document.getElementById('apPanePw');
    var tabEdit  = document.getElementById('apTabEdit');
    var tabPw    = document.getElementById('apTabPw');

    window.switchAdminPane = function (pane) {
        var isPw = pane === 'password';
        paneEdit.hidden = isPw;
        panePw.hidden   = !isPw;
        tabEdit.classList.toggle('active', !isPw);
        tabPw.classList.toggle('active', isPw);
        titleEl.textContent = isPw ? 'Change Password' : 'Edit Profile';
    };

    window.openAdminProfileModal = function (pane) {
        window.switchAdminPane(pane || 'edit');
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    };

    window.closeAdminProfileModal = function () {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('open')) {
            window.closeAdminProfileModal();
        }
    });
    <?php if ($autoOpenPane !== ''): ?>
    document.body.style.overflow = 'hidden';
    <?php endif; ?>
})();
</script>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
