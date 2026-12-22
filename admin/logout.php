<?php
// ============================================================
// MenuQR - Admin Logout (with professional PHP confirmation card)
// GET  : displays centered confirmation card
// POST : verifies CSRF token, destroys session, redirects to login
// ============================================================

require_once __DIR__ . '/../config/auth.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = $_POST['csrf_token'] ?? '';
    $stored    = $_SESSION['csrf_token'] ?? '';

    if (!$submitted || !hash_equals($stored, $submitted)) {
        $error = 'Your session token expired. Please try again.';
    } else {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        header('Location: /admin/login.php');
        exit;
    }
}

$adminName  = $_SESSION['admin_username'] ?? 'Admin';
$csrf       = csrfToken();
$cancelUrl  = '/admin/dashboard.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $refPath = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
    if ($refPath && str_starts_with($refPath, '/admin/') && $refPath !== '/admin/logout.php' && $refPath !== '/admin/login.php') {
        $cancelUrl = $refPath;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Logout – MenuQR Admin</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .logout-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            padding: 2.25rem 2rem 2rem;
            text-align: center;
        }
        .logout-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 1.25rem;
            border-radius: 14px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #e94560;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logout-icon svg { width: 26px; height: 26px; }
        .logout-brand {
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: .45rem;
        }
        h1 {
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: .5rem;
        }
        p {
            font-size: .92rem;
            line-height: 1.6;
            color: #64748b;
            margin-bottom: 1.6rem;
        }
        p strong { color: #1e293b; }
        .logout-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-size: .84rem;
            padding: .65rem .85rem;
            border-radius: 8px;
            margin-bottom: 1.1rem;
        }
        .logout-actions {
            display: flex;
            gap: .75rem;
        }
        .btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 42px;
            border-radius: 10px;
            font-family: inherit;
            font-size: .9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease, transform .15s ease;
        }
        .btn-cancel {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
        }
        .btn-cancel:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .btn-confirm {
            background: #e94560;
            border: 1px solid #e94560;
            color: #ffffff;
        }
        .btn-confirm:hover {
            background: #d63651;
            border-color: #d63651;
            transform: translateY(-1px);
        }
        .logout-actions form { flex: 1; display: flex; }
        .logout-actions form .btn { width: 100%; }
    </style>
</head>
<body>
    <main class="logout-card" role="dialog" aria-labelledby="logoutTitle">
        <div class="logout-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </div>
        <div class="logout-brand">MenuQR Admin Panel</div>
        <h1 id="logoutTitle">Confirm Logout</h1>
        <p>Are you sure you want to log out of your admin session, <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>?</p>

        <?php if ($error !== ''): ?>
            <div class="logout-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="logout-actions">
            <a href="<?= htmlspecialchars($cancelUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-cancel">Cancel</a>
            <form method="POST" action="/admin/logout.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-confirm">Yes, Logout</button>
            </form>
        </div>
    </main>
</body>
</html>
