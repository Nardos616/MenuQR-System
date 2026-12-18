<?php
// ============================================================
// MenuQR - Reusable Sidebar + Mobile Overlay
// $activePage must be set before including this file.
// Valid values: 'dashboard', 'categories', 'menu_items', 'qrcode'
// ============================================================

$activePage     = $activePage ?? '';
$adminUsername  = $_SESSION['admin_username'] ?? 'Admin';
$avatarInitial  = strtoupper(mb_substr($adminUsername, 0, 1));

// Helper: return 'active' class only for the current page
function navClass(string $page, string $current): string {
    return $page === $current ? 'nav-item active' : 'nav-item';
}
?>
<aside class="sidebar" id="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
        </div>
        <div class="sidebar-brand-text">
            <h2>MenuQR</h2>
            <span>Admin Panel</span>
        </div>
    </div>

    <!-- Main navigation -->
    <p class="nav-section-label">Main Menu</p>
    <nav class="sidebar-nav">

        <a href="/admin/dashboard.php" class="<?= navClass('dashboard', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
            Dashboard
        </a>

        <a href="/admin/categories.php" class="<?= navClass('categories', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
            Categories
        </a>

        <a href="/admin/menu_items.php" class="<?= navClass('menu_items', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
            Menu Items
        </a>

        <a href="/admin/qrcode.php" class="<?= navClass('qrcode', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
            QR Code
        </a>

        <a href="/admin/admins.php" class="<?= navClass('admins', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            Admin Accounts
        </a>

        <a href="/admin/reviews.php" class="<?= navClass('reviews', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/></svg>
            Reviews
        </a>

        <a href="/admin/customization_groups.php" class="<?= navClass('customization', $activePage) ?>">
            <svg viewBox="0 0 24 24"><path d="M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z"/></svg>
            <span>Customization</span>
        </a>

    </nav>

    <!-- Account section -->
    <p class="nav-section-label">Account</p>
    <nav class="sidebar-nav" style="padding-bottom:.75rem;">
        <a href="/admin/logout.php" class="nav-item logout">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            Logout
        </a>
    </nav>

    <!-- Admin info -->
    <div class="sidebar-footer">
        <div class="avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="admin-info">
            <div class="admin-name"><?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="admin-role">Administrator</div>
        </div>
    </div>

</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
