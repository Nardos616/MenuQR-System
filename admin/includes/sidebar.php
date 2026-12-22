<?php
// ============================================================
// MenuQR - Reusable Sidebar (White theme + collapsible icon rail)
// Logout is in the topbar, not here.
// ============================================================

$activePage    = $activePage ?? '';
$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$avatarInitial = strtoupper(mb_substr($adminUsername, 0, 1));

function navClass(string $page, string $current): string {
    return $page === $current ? 'nav-item active' : 'nav-item';
}
?>
<script>
// Restore collapsed sidebar preference before paint to avoid layout flicker
(function () {
    try {
        if (window.innerWidth > 768 && localStorage.getItem('menuqr-sidebar-collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (e) {}
})();
</script>
<aside class="sidebar" id="sidebar">

    <!-- Brand + desktop collapse control -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
        </div>
        <div class="sidebar-brand-text">
            <h2>MenuQR</h2>
            <span>Admin Panel</span>
        </div>
        <button type="button" class="sidebar-collapse-btn" id="sidebarCollapseBtn"
                title="Minimize sidebar" aria-label="Minimize sidebar" aria-expanded="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
        </button>
    </div>

    <!-- Navigation — fills remaining height with even gaps -->
    <nav class="sidebar-nav sidebar-nav-fill">

        <a href="/admin/dashboard.php" class="<?= navClass('dashboard', $activePage) ?>" title="Dashboard">
            <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
            <span class="nav-label">Dashboard</span>
        </a>

        <a href="/admin/sales_dashboard.php" class="<?= navClass('sales', $activePage) ?>" title="Sales Dashboard">
            <svg viewBox="0 0 24 24"><path d="M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zM16.2 13h2.8v6h-2.8v-6z"/></svg>
            <span class="nav-label">Sales Dashboard</span>
        </a>

        <a href="/admin/sales.php" class="<?= navClass('sales_overview', $activePage) ?>" title="Sales Overview">
            <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            <span class="nav-label">Sales Overview</span>
        </a>

        <a href="/admin/categories.php" class="<?= navClass('categories', $activePage) ?>" title="Categories">
            <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
            <span class="nav-label">Categories</span>
        </a>

        <a href="/admin/menu_items.php" class="<?= navClass('menu_items', $activePage) ?>" title="Menu Items">
            <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
            <span class="nav-label">Menu Items</span>
        </a>

        <a href="/admin/daily_specials.php" class="<?= navClass('daily_specials', $activePage) ?>" title="Daily Specials">
            <svg viewBox="0 0 24 24"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
            <span class="nav-label">Daily Specials</span>
        </a>

        <a href="/admin/qrcode.php" class="<?= navClass('qrcode', $activePage) ?>" title="QR Code">
            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
            <span class="nav-label">QR Code</span>
        </a>

        <a href="/admin/admins.php" class="<?= navClass('admins', $activePage) ?>" title="Admin Accounts">
            <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            <span class="nav-label">Admin Accounts</span>
        </a>

        <a href="/admin/reviews.php" class="<?= navClass('reviews', $activePage) ?>" title="Reviews">
            <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/></svg>
            <span class="nav-label">Reviews</span>
        </a>

        <a href="/admin/customization_groups.php" class="<?= navClass('customization', $activePage) ?>" title="Customization">
            <svg viewBox="0 0 24 24"><path d="M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z"/></svg>
            <span class="nav-label">Customization</span>
        </a>

    </nav>

</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
