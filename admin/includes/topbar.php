<script src="/assets/js/theme.js"></script>
<?php
// ============================================================
// MenuQR - Reusable Topbar
// Logout button sits beside the admin name on the right.
// ============================================================

$topbarTitle   = $topbarTitle ?? 'Admin Panel';
$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$avatarInitial = strtoupper(mb_substr($adminUsername, 0, 1));
$currentDate   = date('l, F j, Y');
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open menu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6"  x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <span class="topbar-title"><?= htmlspecialchars($topbarTitle, ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <div class="topbar-right">

        <!-- Current date -->
        <div class="topbar-date">
            <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
            </svg>
            <?= htmlspecialchars($currentDate, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <!-- Theme toggle -->
        <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" aria-label="Toggle theme">
            <svg viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>
        </button>

        <!-- Admin badge + logout -->
        <div class="topbar-user-group">
            <div class="topbar-admin">
                <div class="avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></div>
                <span class="topbar-admin-name"><?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <!-- Logout button beside the name -->
            <a href="/admin/logout.php" class="topbar-logout" title="Logout">
                <svg viewBox="0 0 24 24">
                    <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                </svg>
            </a>
        </div>

    </div>
</header>
