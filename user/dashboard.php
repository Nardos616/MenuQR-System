<?php
// ============================================================
// MenuQR - Customer Dashboard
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

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'User';

require_once __DIR__ . '/../config/recommendations.php';
require_once __DIR__ . '/../config/daily_specials.php';

// Today's active specials
$todaySpecials = getSpecialsForDate($pdo, date('Y-m-d'), true);

// Average ratings for today's specials
$specialRatings = [];
if (!empty($todaySpecials)) {
    $rStmt = $pdo->query(
        "SELECT menu_item_id, ROUND(AVG(rating), 1) AS avg_rating
         FROM reviews
         WHERE is_hidden = 0
         GROUP BY menu_item_id"
    );
    foreach ($rStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $specialRatings[(int)$r['menu_item_id']] = (float)$r['avg_rating'];
    }
}
$custIdsStmt     = $pdo->query("SELECT DISTINCT menu_item_id FROM menu_item_customizations");
$customizableIds = array_map('intval', $custIdsStmt->fetchAll(PDO::FETCH_COLUMN));

// Stats
$cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE user_id = ?");
$cartStmt->execute([$userId]);
$cartCount = (int)$cartStmt->fetchColumn();

$favStmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$favStmt->execute([$userId]);
$favCount = (int)$favStmt->fetchColumn();

$ordStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$ordStmt->execute([$userId]);
$ordCount = (int)$ordStmt->fetchColumn();

// Last 3 orders
$recentStmt = $pdo->prepare(
    "SELECT id, order_number, created_at, order_type, total_amount, status
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 3"
);
$recentStmt->execute([$userId]);
$recentOrders = $recentStmt->fetchAll();

// Personalised recommendations (4 items for the dashboard widget)
$dashRecommendations = getPersonalRecommendations($pdo, $userId, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>Welcome back, <?= e($userName) ?>!</h1>
    <p>Manage your orders, favorites, and profile.</p>
</div>

<div class="section">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <span>Dashboard</span>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <a href="/user/cart.php" class="stat-card stat-card-link" title="View your cart">
            <div class="stat-icon stat-icon-primary">🛒</div>
            <div class="stat-value"><?= $cartCount ?></div>
            <div class="stat-label">Items in Cart</div>
        </a>
        <a href="/user/favorites.php" class="stat-card stat-card-link" title="View your favorites">
            <div class="stat-icon stat-icon-primary">❤️</div>
            <div class="stat-value"><?= $favCount ?></div>
            <div class="stat-label">Favorites</div>
        </a>
        <a href="/user/orders.php" class="stat-card stat-card-link" title="View your orders">
            <div class="stat-icon stat-icon-blue">📦</div>
            <div class="stat-value"><?= $ordCount ?></div>
            <div class="stat-label">Total Orders</div>
        </a>
    </div>

    <!-- Quick actions -->
    <div class="quick-actions">
        <a href="/menu.php"           class="btn btn-primary">🍽️ View Menu</a>
        <a href="/user/favorites.php" class="btn btn-secondary">❤️ Favorites</a>
        <a href="/user/orders.php"    class="btn btn-secondary">📦 My Orders</a>
        <a href="/user/cart.php"      class="btn btn-secondary">🛒 Cart</a>
        <a href="/user/profile.php"   class="btn btn-secondary">👤 Profile</a>
    </div>

    <?php if (!empty($todaySpecials)): ?>
    <!-- Today's Special Showcase -->
    <section class="dash-specials">
        <div class="dash-specials-head">
            <div>
                <span class="specials-eyebrow"><?= e(date('l, M j')) ?></span>
                <h2 class="dash-specials-title">Today's Special</h2>
            </div>
            <a href="/menu.php" class="section-link">Full Menu →</a>
        </div>
        <div class="specials-grid">
            <?php foreach ($todaySpecials as $sp):
                $spId      = (int)$sp['menu_item_id'];
                $imgFile   = $sp['image'] ?? '';
                $hasImg    = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile);
                $regPrice  = (float)$sp['regular_price'];
                $specPrice = $sp['special_price'] !== null ? (float)$sp['special_price'] : $regPrice;
                $hasDisc   = $sp['special_price'] !== null && $specPrice < $regPrice && $regPrice > 0;
                $discPct   = $hasDisc ? (int)round((($regPrice - $specPrice) / $regPrice) * 100) : 0;
                $avg       = $specialRatings[$spId] ?? 0;
                $isCust    = in_array($spId, $customizableIds, true);
                $menuUrl   = '/menu.php?search=' . rawurlencode($sp['food_name']);
            ?>
            <article class="special-card food-card-clickable" onclick="window.location='<?= e($menuUrl) ?>'">
                <div class="special-card-media">
                    <?php if ($hasImg): ?>
                        <img class="special-card-img"
                             src="/uploads/menu/<?= rawurlencode($imgFile) ?>"
                             alt="<?= e($sp['food_name']) ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="food-card-placeholder special-card-placeholder">
                            <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                        </div>
                    <?php endif; ?>
                    <div class="special-card-badges">
                        <span class="dish-special-badge"><?= e($sp['badge_label']) ?></span>
                        <?php if ($discPct > 0): ?>
                            <span class="dish-discount-pill">-<?= $discPct ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="special-card-body">
                    <div class="dish-row-top">
                        <h3 class="special-card-name"><?= e($sp['food_name']) ?></h3>
                        <?php if ($avg > 0): ?>
                            <span class="dish-rating">
                                <span class="dish-rating-star" aria-hidden="true">★</span>
                                <span class="dish-rating-val"><?= number_format($avg, 1) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="special-card-cat"><?= e($sp['category_name']) ?></div>
                    <?php if (!empty($sp['note'])): ?>
                        <p class="dish-special-note"><?= e($sp['note']) ?></p>
                    <?php endif; ?>
                    <div class="special-card-footer">
                        <?php if ($isCust): ?>
                            <a href="<?= e($menuUrl) ?>" class="btn-add-cart dish-add-btn" onclick="event.stopPropagation()">Add to Cart</a>
                        <?php else: ?>
                            <button type="button" class="btn-add-cart dish-add-btn"
                                    onclick="event.stopPropagation(); dashAddToCart(this, <?= $spId ?>)">Add to Cart</button>
                        <?php endif; ?>
                        <span class="dish-price-group">
                            <?php if ($hasDisc): ?>
                                <span class="dish-price-old">Birr <?= number_format($regPrice, 2) ?></span>
                            <?php endif; ?>
                            <span class="special-card-price">Birr <?= number_format($specPrice, 2) ?></span>
                        </span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recent orders -->
    <h2 style="font-size:1.1rem;font-weight:800;color:var(--dark);margin-bottom:1rem;">Recent Orders</h2>

    <?php if (empty($recentOrders)): ?>
    <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:2.5rem;text-align:center;color:var(--text-sec);">
        <p style="font-size:2rem;margin-bottom:.75rem;">📭</p>
        <p style="font-weight:600;">No orders yet.</p>
        <p style="font-size:.875rem;margin-top:.35rem;margin-bottom:1rem;">Go browse our menu and place your first order!</p>
        <a href="/menu.php" class="btn btn-primary btn-sm">View Menu</a>
    </div>
    <?php else: ?>
    <div class="data-table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentOrders as $ord): ?>
                <tr>
                    <td><strong><?= e($ord['order_number']) ?></strong></td>
                    <td><?= e(date('M j, Y', strtotime($ord['created_at']))) ?></td>
                    <td><?= $ord['order_type'] === 'dine_in' ? '🪑 Dine-in' : '🥡 Takeaway' ?></td>
                    <td><strong>Birr <?= number_format((float)$ord['total_amount'], 2) ?></strong></td>
                    <td><span class="badge badge-<?= e($ord['status']) ?>"><?= e(ucfirst($ord['status'])) ?></span></td>
                    <td><a href="/user/order_track.php?id=<?= (int)$ord['id'] ?>" class="btn btn-secondary btn-sm">Track</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p style="margin-top:.75rem;"><a href="/user/orders.php" style="font-size:.88rem;color:var(--primary);font-weight:600;">View all orders →</a></p>
    <?php endif; ?>

    <!-- Recommendations widget -->
    <?php if (!empty($dashRecommendations)): ?>
    <h2 style="font-size:1.1rem;font-weight:800;color:var(--text);margin-bottom:1rem;margin-top:2rem;">
        🍽️ Recommended for You
    </h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;margin-bottom:2rem;">
        <?php foreach ($dashRecommendations as $rec): ?>
        <?php
            $imgFile = $rec['image'] ?? '';
            $hasImg  = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile);
        ?>
        <div style="background:var(--white,#fff);border:1px solid var(--border,#e2e8f0);border-radius:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.07);display:flex;flex-direction:column;">
            <?php if ($hasImg): ?>
                <img src="/uploads/menu/<?= e($imgFile) ?>"
                     alt="<?= e($rec['food_name']) ?>"
                     style="width:100%;aspect-ratio:4/3;object-fit:cover;display:block;">
            <?php else: ?>
                <div style="width:100%;aspect-ratio:4/3;background:#f1f5f9;display:flex;align-items:center;justify-content:center;">
                    <svg viewBox="0 0 24 24" style="width:40px;height:40px;fill:#94a3b8;opacity:.4"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </div>
            <?php endif; ?>
            <div style="padding:.85rem;flex:1;">
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#e94560;margin-bottom:.25rem;">
                    <?= e($rec['category_name']) ?>
                </div>
                <div style="font-size:.92rem;font-weight:700;color:var(--text,#1e293b);margin-bottom:.2rem;">
                    <?= e($rec['food_name']) ?>
                </div>
                <div style="font-size:.78rem;color:var(--text-sec,#64748b);">
                    <?= recReasonLabel($rec['rec_reason'] ?? 'popular') ?>
                </div>
            </div>
            <div style="padding:.6rem .85rem;border-top:1px solid var(--border,#e2e8f0);display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:.95rem;font-weight:800;color:var(--text,#1e293b);">
                    Birr <?= number_format((float)$rec['price'], 2) ?>
                </span>
                <a href="/menu.php" style="font-size:.78rem;font-weight:700;color:#e94560;text-decoration:none;">
                    View →
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Logout -->
    <div style="margin-top:1.5rem;">
        <button type="button" class="btn btn-secondary" style="color:#e94560;border-color:#fecaca;"
                onclick="document.getElementById('logoutModal').classList.add('active')">
            Sign Out
        </button>
    </div>

</div>

<!-- Logout modal -->
<div class="modal-backdrop" id="logoutModal" onclick="if(event.target===this)this.classList.remove('active')">
    <div class="modal modal-sm">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
        </div>
        <h3>Sign out?</h3>
        <p>Are you sure you want to sign out of your MenuQR account?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary"
                    onclick="document.getElementById('logoutModal').classList.remove('active')">Cancel</button>
            <a href="/user/logout.php" class="btn btn-primary">Yes, Sign Out</a>
        </div>
    </div>
</div>

<script>
(function() {
    var DASH_CSRF = <?= json_encode(csrfToken()) ?>;
    window.dashAddToCart = function(btn, itemId) {
        if (!btn || btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        var orig = btn.textContent;
        btn.textContent = 'Adding…';
        fetch('/user/cart_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
                action: 'add',
                menu_item_id: String(itemId),
                quantity: '1',
                csrf_token: DASH_CSRF
            }).toString()
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.status === 'ok') {
                var badge = document.getElementById('navCartBadge');
                if (badge && data.cart_count !== undefined) badge.textContent = data.cart_count;
                btn.textContent = 'Added ✓';
                btn.classList.add('is-added');
            } else {
                btn.textContent = 'Try again';
            }
            setTimeout(function() {
                btn.textContent = orig;
                btn.classList.remove('is-added');
                btn.dataset.busy = '';
            }, 1500);
        })
        .catch(function() {
            btn.textContent = orig;
            btn.dataset.busy = '';
        });
    };
})();
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
