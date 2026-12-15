<?php
// ============================================================
// MenuQR - Customer Homepage
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/config/database.php';
    define('MENUQR_DB_LOADED', true);
}
require_once __DIR__ . '/config/recommendations.php';

$loggedIn = !empty($_SESSION['user_id']);
$userId   = $loggedIn ? (int)$_SESSION['user_id'] : 0;
$userName = $_SESSION['user_name'] ?? '';

// Categories with available item counts
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id
     ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

// Personalised or popular recommendations (6 items)
if ($loggedIn) {
    $recommendedItems   = getPersonalRecommendations($pdo, $userId, 6);
    $isPersonalised     = true;
} else {
    $recommendedItems   = getPopularItems($pdo, 6);
    $isPersonalised     = false;
}

// Global popular items (always data-driven, excludes cancelled orders)
// Skip IDs already shown in recommendations to avoid repetition
$shownIds    = array_column($recommendedItems, 'id');
$popularItems = getPopularItems($pdo, 6, $shownIds);

// Newest available items (featured section)
$featuredStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
            c.category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY m.created_at DESC, m.id DESC
     LIMIT 6"
);
$featuredItems = $featuredStmt->fetchAll();

$catIcons = ['🍔','🍕','🌮','🍜','🥗','🍣','🥩','🍰','🥤','☕','🍺','🍷'];

// ── Reusable food card renderer (closure) ───────────────────
function renderCard(array $item, string $baseDir, bool $showReason = false): void
{
    $imgFile = $item['image'] ?? '';
    $hasImg  = $imgFile && file_exists($baseDir . '/uploads/menu/' . $imgFile);
    $reason  = $item['rec_reason'] ?? '';
    ?>
    <div class="food-card food-card-clickable" onclick="window.location='/menu.php'">
        <div class="food-card-img-wrap">
            <?php if ($hasImg): ?>
                <img class="food-card-img"
                     src="/uploads/menu/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                     loading="lazy">
            <?php else: ?>
                <div class="food-card-placeholder">
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </div>
            <?php endif; ?>
            <span class="food-card-cat"><?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($showReason && $reason && $reason !== 'popular'): ?>
                <span class="rec-reason-badge"><?= recReasonLabel($reason) ?></span>
            <?php endif; ?>
        </div>
        <div class="food-card-body">
            <div class="food-card-name"><?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="food-card-desc">
                <?= $item['description']
                    ? htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')
                    : '<em>No description.</em>' ?>
            </div>
        </div>
        <div class="food-card-footer">
            <span class="food-price">Birr <?= number_format((float)$item['price'], 2) ?></span>
            <a href="/menu.php" class="btn-add-cart" onclick="event.stopPropagation()">
                <svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                Add
            </a>
        </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MenuQR – Scan. Order. Enjoy.</title>
    <meta name="description" content="Browse our digital menu, save favorites, and place orders online.">
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- =========================================================
     HERO
     ========================================================= -->
<section class="hero-section">
    <div class="hero-logo-mark">
        <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
    </div>
    <h1>MenuQR</h1>
    <p class="tagline">Scan. Order. Enjoy.</p>
    <div class="hero-cta">
        <a href="/menu.php" class="btn btn-primary">
            <svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:currentColor"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.08 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
            View Menu
        </a>
        <a href="/menu.php" class="btn btn-outline-white">Order Now</a>
    </div>
    <form class="hero-search" method="GET" action="/menu.php">
        <input type="text" name="search" placeholder="Search for a dish or drink…" autocomplete="off">
        <button type="submit">
            <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            Search
        </button>
    </form>
</section>

<!-- =========================================================
     CATEGORIES
     ========================================================= -->
<?php if (!empty($categories)): ?>
<div class="section">
    <div class="section-header">
        <div>
            <h2 class="section-title">Browse by <span>Category</span></h2>
            <p class="section-subtitle">Pick your favourite type of food</p>
        </div>
        <a href="/menu.php" class="section-link">View all →</a>
    </div>
    <div class="cat-quick">
        <?php foreach ($categories as $i => $cat): ?>
        <a href="/menu.php?category=<?= (int)$cat['id'] ?>" class="cat-card">
            <div class="cat-card-icon"><?= $catIcons[$i % count($catIcons)] ?></div>
            <div class="cat-card-name"><?= e($cat['category_name']) ?></div>
            <div class="cat-card-count"><?= (int)$cat['item_count'] ?> item<?= $cat['item_count'] != 1 ? 's' : '' ?></div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================
     RECOMMENDED FOR YOU  /  POPULAR ITEMS
     ========================================================= -->
<?php if (!empty($recommendedItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <?php if ($isPersonalised): ?>
                <h2 class="section-title">👤 Recommended <span>for You</span></h2>
                <p class="section-subtitle">Based on your order history with <?= e($userName) ?></p>
            <?php else: ?>
                <h2 class="section-title">🔥 <span>Popular</span> Items</h2>
                <p class="section-subtitle">Most ordered by our customers</p>
            <?php endif; ?>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($recommendedItems as $item): ?>
            <?php renderCard($item, __DIR__, $isPersonalised); ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================
     SITE-WIDE POPULAR  (shown to logged-in users as a second section,
     filled only when there are items not already shown above)
     ========================================================= -->
<?php if ($isPersonalised && !empty($popularItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <h2 class="section-title">🔥 <span>Popular</span> Right Now</h2>
            <p class="section-subtitle">What everyone is ordering today</p>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($popularItems as $item): ?>
            <?php renderCard($item, __DIR__, false); ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================
     FEATURED / NEWEST ITEMS
     ========================================================= -->
<?php if (!empty($featuredItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <h2 class="section-title">✨ <span>New</span> on the Menu</h2>
            <p class="section-subtitle">The latest additions to our menu</p>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($featuredItems as $item): ?>
            <?php renderCard($item, __DIR__, false); ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (empty($recommendedItems) && empty($featuredItems)): ?>
<div class="section" style="text-align:center; padding:5rem 1.5rem;">
    <p style="font-size:3rem; margin-bottom:1rem;">🍽️</p>
    <h3 style="font-size:1.3rem; font-weight:700; color:var(--text); margin-bottom:.5rem;">Menu coming soon</h3>
    <p style="color:var(--text-sec);">We're still adding items. Check back shortly!</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>
</body>
</html>
