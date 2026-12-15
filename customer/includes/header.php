<?php
// Guard against double-inclusion of core configs
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../../config/database.php';
    define('MENUQR_DB_LOADED', true);
}
if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}

$_navLoggedIn   = !empty($_SESSION['user_id']);
$_navUserName   = $_SESSION['user_name'] ?? '';
$_navCartCount  = 0;

if ($_navLoggedIn) {
    $__cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE user_id = ?");
    $__cartStmt->execute([(int)$_SESSION['user_id']]);
    $_navCartCount = (int)$__cartStmt->fetchColumn();
}

// Determine initial for avatar
$_navInitial = $_navLoggedIn ? mb_strtoupper(mb_substr($_navUserName, 0, 1)) : '?';
?>
<script src="/assets/js/theme.js"></script>
<link rel="stylesheet" href="/assets/css/customer.css">
<nav class="cust-nav">
    <div class="nav-inner">
        <!-- Logo -->
        <a href="/index.php" class="nav-logo">
            <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
            MenuQR
        </a>

        <!-- Desktop links -->
        <div class="nav-links">
            <a href="/index.php"           class="nav-link">Home</a>
            <a href="/menu.php"            class="nav-link">Menu</a>
            <a href="/user/favorites.php"  class="nav-link">Favorites</a>
            <a href="/user/orders.php"     class="nav-link">My Orders</a>
            <a href="/user/reviews.php"    class="nav-link">My Reviews</a>
            <a href="/about.php"           class="nav-link">About</a>
            <a href="/contact.php"         class="nav-link">Contact</a>
        </div>

        <!-- Right side -->
        <div class="nav-right">
            <!-- Theme toggle -->
            <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" aria-label="Toggle theme">
              <svg viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>
            </button>

            <!-- Cart -->
            <a href="/user/cart.php" class="cart-btn" title="Shopping Cart">
                <svg viewBox="0 0 24 24"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                <span class="cart-badge" id="navCartBadge"><?= (int)$_navCartCount ?></span>
            </a>

            <?php if ($_navLoggedIn): ?>
                <!-- Profile dropdown -->
                <div class="profile-dropdown" id="profileDropdown">
                    <button type="button" class="profile-trigger" onclick="toggleProfileMenu()">
                        <div class="profile-avatar"><?= e($_navInitial) ?></div>
                        <?= e($_navUserName) ?>
                        <svg viewBox="0 0 24 24"><path d="M7 10l5 5 5-5z"/></svg>
                    </button>
                    <div class="dropdown-menu" id="profileMenu">
                        <a href="/user/dashboard.php" class="dropdown-item">
                            <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                            Dashboard
                        </a>
                        <a href="/user/profile.php" class="dropdown-item">
                            <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                            Profile
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="/user/logout.php" class="dropdown-item danger">
                            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
                            Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="/admin/login.php" class="nav-btn nav-btn-outline">Login</a>
                <a href="/register.php"    class="nav-btn nav-btn-primary">Register</a>
            <?php endif; ?>
        </div>

        <!-- Hamburger (mobile) -->
        <button class="nav-hamburger" id="navHamburger" onclick="toggleMobileNav()" aria-label="Toggle menu">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>

    <!-- Mobile nav -->
    <div class="nav-mobile" id="navMobile">
        <a href="/index.php"           class="nav-link">Home</a>
        <a href="/menu.php"            class="nav-link">Menu</a>
        <a href="/user/favorites.php"  class="nav-link">Favorites</a>
        <a href="/user/orders.php"     class="nav-link">My Orders</a>
        <a href="/user/reviews.php"    class="nav-link">My Reviews</a>
        <a href="/about.php"           class="nav-link">About</a>
        <a href="/contact.php"         class="nav-link">Contact</a>
        <?php if ($_navLoggedIn): ?>
            <a href="/user/dashboard.php" class="nav-link">Dashboard</a>
            <a href="/user/profile.php"   class="nav-link">Profile</a>
            <a href="/user/logout.php"    class="nav-link" style="color:#e94560;">Logout</a>
        <?php else: ?>
            <div class="nav-mobile-auth">
                <a href="/admin/login.php" class="nav-btn nav-btn-outline">Login</a>
                <a href="/register.php"    class="nav-btn nav-btn-primary">Register</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
<script>
function toggleMobileNav() {
    var nav = document.getElementById('navMobile');
    var btn = document.getElementById('navHamburger');
    nav.classList.toggle('open');
    btn.classList.toggle('open');
}
function toggleProfileMenu() {
    var menu = document.getElementById('profileMenu');
    if (menu) menu.classList.toggle('open');
}
document.addEventListener('click', function(e) {
    var pd = document.getElementById('profileDropdown');
    if (pd && !pd.contains(e.target)) {
        var menu = document.getElementById('profileMenu');
        if (menu) menu.classList.remove('open');
    }
});
</script>
