<?php

// ============================================================
// MenuQR - User Dashboard
// Full implementation coming in the next phase.
// ============================================================

require_once __DIR__ . '/../config/auth.php';

// Block unauthenticated access
if (empty($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – MenuQR</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 60%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .card {
            background: #fff;
            border-radius: 20px;
            padding: 3rem 2.5rem;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0,0,0,.35);
            width: 100%;
            max-width: 480px;
            animation: up .4s ease both;
        }

        @keyframes up {
            from { opacity:0; transform:translateY(20px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .logo {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, #e94560, #0f3460);
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
        .logo svg { width: 32px; height: 32px; fill: #fff; }

        h1 { font-size: 1.5rem; font-weight: 800; color: #1a1a2e; margin-bottom: .4rem; }
        .sub { font-size: .95rem; color: #64748b; margin-bottom: 2rem; line-height: 1.6; }

        .coming-soon-badge {
            display: inline-block;
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            border-radius: 999px;
            padding: .35rem 1rem;
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-bottom: 1.5rem;
        }

        .illustration {
            font-size: 4rem;
            line-height: 1;
            margin-bottom: 1.5rem;
        }

        .info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            font-size: .85rem;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 1.75rem;
            text-align: left;
        }
        .info strong { color: #1e293b; }

        .btn-logout {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .65rem 1.4rem;
            background: #e94560;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: opacity .2s;
        }
        .btn-logout:hover { opacity: .88; }
        .btn-logout svg { width: 16px; height: 16px; fill: #fff; }

        .menu-link {
            display: block;
            margin-top: 1rem;
            font-size: .85rem;
            color: #0f3460;
            text-decoration: none;
            font-weight: 600;
        }
        .menu-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="card">

    <div class="logo">
        <svg viewBox="0 0 24 24">
            <path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/>
        </svg>
    </div>

    <div class="coming-soon-badge">Coming Soon</div>

    <div class="illustration">🍽️</div>

    <h1>Hey, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>!</h1>
    <p class="sub">Your personal MenuQR dashboard is on its way.<br>We're building something great for you.</p>

    <div class="info">
        <strong>What's coming in your dashboard:</strong><br>
        Browse the full menu · Save your favourite dishes ·
        View order history · Manage your profile and preferences.
    </div>

    <a href="/user/logout.php" class="btn-logout">
        <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
        Sign Out
    </a>

    <a href="/menu.php" class="menu-link">← Browse the menu</a>

</div>

</body>
</html>
