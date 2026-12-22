<?php

// ============================================================
// MenuQR - Admin Dashboard
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Fetch dashboard statistics ----------------------------

$stmtTotal = $pdo->query("SELECT COUNT(*) FROM menu_items");
$totalItems = (int) $stmtTotal->fetchColumn();

$stmtCats = $pdo->query("SELECT COUNT(*) FROM categories");
$totalCategories = (int) $stmtCats->fetchColumn();

$stmtAvail = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE availability = 1");
$stmtAvail->execute();
$availableItems = (int) $stmtAvail->fetchColumn();

$unavailableItems = $totalItems - $availableItems;

// --- Page config -------------------------------------------
$activePage    = 'dashboard';
$topbarTitle   = 'Dashboard';
$adminUsername = $_SESSION['admin_username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-heading">
            <h1>Welcome back, <?= e($adminUsername) ?>! 👋</h1>
            <p>Here's what's happening with your menu today.</p>
        </div>

        <!-- Stat cards -->
        <div class="stats-grid">

            <a href="/admin/menu_items.php" class="stat-card card-blue stat-card-link" title="View all menu items">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Menu Items</div>
                    <div class="stat-value"><?= $totalItems ?></div>
                    <div class="stat-sub">Across all categories</div>
                </div>
            </a>

            <a href="/admin/categories.php" class="stat-card card-purple stat-card-link" title="View all categories">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Categories</div>
                    <div class="stat-value"><?= $totalCategories ?></div>
                    <div class="stat-sub">Menu sections</div>
                </div>
            </a>

            <a href="/admin/menu_items.php?avail=1" class="stat-card card-green stat-card-link" title="View available menu items">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Available</div>
                    <div class="stat-value"><?= $availableItems ?></div>
                    <div class="stat-sub">Currently on the menu</div>
                </div>
            </a>

            <a href="/admin/menu_items.php?avail=0" class="stat-card card-red stat-card-link" title="View unavailable menu items">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Unavailable</div>
                    <div class="stat-value"><?= $unavailableItems ?></div>
                    <div class="stat-sub">Hidden from customers</div>
                </div>
            </a>

        </div>

        <!-- Bottom panels -->
        <div class="panels-grid">

            <div class="panel">
                <h3 class="panel-title">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                    Getting Started
                </h3>
                <div class="welcome-body">
                    <p>Welcome to the <strong>MenuQR</strong> admin panel. Use this dashboard to manage your digital restaurant menu.</p>
                    <p>Start by creating <strong>categories</strong> (e.g. Starters, Mains, Desserts, Drinks), then add your <strong>menu items</strong> under each category.</p>
                    <p>Once your menu is ready, use the <strong>QR Code</strong> page to generate a scannable code customers can use to view the menu on their phones.</p>
                </div>
            </div>

            <div class="panel">
                <h3 class="panel-title">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    Quick Actions
                </h3>
                <ul class="quick-links">
                    <li>
                        <a href="/admin/categories.php" class="quick-link-item">
                            <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                            Manage Categories
                            <svg class="ql-arrow" viewBox="0 0 24 24"><path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/menu_items.php" class="quick-link-item">
                            <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
                            Manage Menu Items
                            <svg class="ql-arrow" viewBox="0 0 24 24"><path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/daily_specials.php" class="quick-link-item">
                            <svg viewBox="0 0 24 24"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                            Manage Daily Specials
                            <svg class="ql-arrow" viewBox="0 0 24 24"><path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/qrcode.php" class="quick-link-item">
                            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
                            Generate QR Code
                            <svg class="ql-arrow" viewBox="0 0 24 24"><path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
                        </a>
                    </li>
                </ul>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
