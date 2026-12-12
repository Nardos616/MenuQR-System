<?php
// ============================================================
// MenuQR - Customer Favorites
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

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.availability, m.category_id,
            c.category_name
     FROM favorites f
     JOIN menu_items m ON f.menu_item_id = m.id
     JOIN categories c ON m.category_id = c.id
     WHERE f.user_id = ?
     ORDER BY f.created_at DESC"
);
$stmt->execute([$userId]);
$favorites = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorites – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>My Favorites</h1>
    <p>Your saved dishes, all in one place.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/dashboard.php">Dashboard</a>
        <span class="breadcrumb-sep">›</span>
        <span>Favorites</span>
    </div>

    <?php if (empty($favorites)): ?>
    <div style="text-align:center;padding:4rem 1.5rem;background:#fff;border:1px solid var(--border);border-radius:var(--radius);">
        <p style="font-size:3rem;margin-bottom:.75rem;">💔</p>
        <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-sec);margin-bottom:.4rem;">No favorites yet</h3>
        <p style="font-size:.875rem;color:var(--text-muted);margin-bottom:1.25rem;">Browse our menu and tap the heart icon to save your favourites.</p>
        <a href="/menu.php" class="btn btn-primary">Browse Menu</a>
    </div>
    <?php else: ?>
    <div class="cards-grid" id="favsGrid">
        <?php foreach ($favorites as $item): ?>
        <?php $imgFile = $item['image']; $hasImg = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile); ?>
        <div class="food-card" id="fav-card-<?= (int)$item['id'] ?>">
            <div class="food-card-img-wrap">
                <?php if ($hasImg): ?>
                    <img class="food-card-img" src="/uploads/menu/<?= e($imgFile) ?>" alt="<?= e($item['food_name']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="food-card-placeholder"><svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg></div>
                <?php endif; ?>
                <span class="food-card-cat"><?= e($item['category_name']) ?></span>
            </div>
            <div class="food-card-body">
                <div class="food-card-name"><?= e($item['food_name']) ?></div>
                <div class="food-card-desc"><?= $item['description'] ? e($item['description']) : '<em>No description.</em>' ?></div>
            </div>
            <div class="food-card-footer">
                <span class="food-price">Birr <?= number_format((float)$item['price'], 2) ?></span>
                <?php if ($item['availability']): ?>
                    <span class="badge badge-available">Available</span>
                <?php else: ?>
                    <span class="badge badge-unavailable">Unavailable</span>
                <?php endif; ?>
            </div>
            <div class="fav-card-actions">
                <?php if ($item['availability']): ?>
                <button type="button" class="btn-add-cart" onclick="addToCart(<?= (int)$item['id'] ?>)">
                    <svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                    Add to Cart
                </button>
                <?php endif; ?>
                <button type="button" class="btn-remove-fav" onclick="removeFav(<?= (int)$item['id'] ?>)">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    Remove
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

function addToCart(id) {
    fetch('/user/cart_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=add&menu_item_id=' + id + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.cart_count !== undefined) {
            var badge = document.getElementById('navCartBadge');
            if (badge) badge.textContent = data.cart_count;
        }
    });
}

function removeFav(id) {
    fetch('/user/favorites_toggle.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'menu_item_id=' + id + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'removed') {
            var card = document.getElementById('fav-card-' + id);
            if (card) {
                card.style.transition = 'opacity .3s';
                card.style.opacity = '0';
                setTimeout(function() {
                    card.remove();
                    var grid = document.getElementById('favsGrid');
                    if (grid && grid.children.length === 0) {
                        window.location.reload();
                    }
                }, 300);
            }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
