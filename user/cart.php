<?php
// ============================================================
// MenuQR - Shopping Cart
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

if (!function_exists('calculateCustomizationExtra')) {
    require_once __DIR__ . '/../config/customization.php';
}

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT ci.id AS cart_id, ci.quantity, ci.customization_data,
            m.id AS item_id, m.food_name, m.price, m.image, m.availability
     FROM cart_items ci
     JOIN menu_items m ON ci.menu_item_id = m.id
     WHERE ci.user_id = ?
     ORDER BY ci.created_at DESC"
);
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$total = 0.0;
foreach ($cartItems as &$ci) {
    $custInfo  = null;
    $extraCost = 0.0;
    if (!empty($ci['customization_data'])) {
        $custInfo = json_decode($ci['customization_data'], true);
        // Use stored extra_price (safe for display; server re-verifies at checkout)
        $extraCost = isset($custInfo['extra_price']) ? (float)$custInfo['extra_price'] : 0.0;
    }
    $ci['extra_price'] = $extraCost;
    $ci['unit_price']  = (float)$ci['price'] + $extraCost;
    $ci['subtotal']    = $ci['unit_price'] * (int)$ci['quantity'];
    $total += $ci['subtotal'];
    // Fetch option details for display
    $ci['cust_options'] = [];
    if ($custInfo && !empty($custInfo['option_ids'])) {
        $ids   = array_map('intval', $custInfo['option_ids']);
        $phs   = implode(',', array_fill(0, count($ids), '?'));
        $optSt = $pdo->prepare(
            "SELECT co.name, co.extra_price, cg.name AS group_name
             FROM customization_options co
             INNER JOIN customization_groups cg ON cg.id = co.group_id
             WHERE co.id IN ($phs)"
        );
        $optSt->execute($ids);
        $ci['cust_options'] = $optSt->fetchAll();
    }
}
unset($ci);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>Shopping Cart</h1>
    <p>Review your items before placing an order.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/menu.php">Menu</a>
        <span class="breadcrumb-sep">›</span>
        <span>Cart</span>
    </div>

    <?php if (empty($cartItems)): ?>
    <div style="text-align:center;padding:4rem 1.5rem;background:#fff;border:1px solid var(--border);border-radius:var(--radius);">
        <p style="font-size:3rem;margin-bottom:.75rem;">🛒</p>
        <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-sec);margin-bottom:.4rem;">Your cart is empty</h3>
        <p style="font-size:.875rem;color:var(--text-muted);margin-bottom:1.25rem;">Browse our menu and add something delicious!</p>
        <a href="/menu.php" class="btn btn-primary">Browse Menu</a>
    </div>
    <?php else: ?>
    <div class="cart-layout">
        <!-- Items -->
        <div class="cart-items-list" id="cartList">
            <?php foreach ($cartItems as $ci): ?>
            <?php $imgFile = $ci['image']; $hasImg = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile); ?>
            <div class="cart-item" id="cart-row-<?= (int)$ci['item_id'] ?>">
                <?php if ($hasImg): ?>
                    <img class="cart-item-img" src="/uploads/menu/<?= e($imgFile) ?>" alt="<?= e($ci['food_name']) ?>">
                <?php else: ?>
                    <div class="cart-item-placeholder"><svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg></div>
                <?php endif; ?>

                <div class="cart-item-info">
                    <div class="cart-item-name"><?= e($ci['food_name']) ?></div>
                    <div class="cart-item-price">Birr <?= number_format((float)$ci['price'], 2) ?> each<?= $ci['extra_price'] > 0 ? ' + Birr ' . number_format($ci['extra_price'], 2) . ' extras' : '' ?></div>
                    <?php if (!empty($ci['cust_options'])): ?>
                    <ul class="cart-customizations">
                        <?php foreach ($ci['cust_options'] as $co): ?>
                        <li><?= e($co['group_name']) ?>: <?= e($co['name']) ?><?= (float)$co['extra_price'] > 0 ? ' (+' . number_format((float)$co['extra_price'], 2) . ' Birr)' : '' ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <div class="qty-controls">
                        <button type="button" class="qty-btn"
                                onclick="updateQty(<?= (int)$ci['item_id'] ?>, <?= (int)$ci['quantity'] - 1 ?>)">−</button>
                        <span class="qty-value" id="qty-<?= (int)$ci['item_id'] ?>"><?= (int)$ci['quantity'] ?></span>
                        <button type="button" class="qty-btn"
                                onclick="updateQty(<?= (int)$ci['item_id'] ?>, <?= (int)$ci['quantity'] + 1 ?>)">+</button>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:.5rem;">
                    <span class="cart-item-subtotal" id="sub-<?= (int)$ci['item_id'] ?>">
                        Birr <?= number_format($ci['subtotal'], 2) ?>
                    </span>
                    <button type="button" class="cart-item-remove"
                            onclick="removeItem(<?= (int)$ci['item_id'] ?>)">
                        <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary -->
        <div class="cart-summary">
            <h3>Order Summary</h3>
            <?php foreach ($cartItems as $ci): ?>
            <div class="summary-row">
                <span><?= e($ci['food_name']) ?> × <?= (int)$ci['quantity'] ?></span>
                <span>Birr <?= number_format($ci['subtotal'], 2) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="summary-total">
                <span>Total</span>
                <span id="cartTotal">Birr <?= number_format($total, 2) ?></span>
            </div>
            <div style="margin-top:1.25rem;">
                <a href="/user/checkout.php" class="btn btn-primary" style="width:100%;justify-content:center;">
                    Proceed to Checkout →
                </a>
            </div>
            <div style="margin-top:.6rem;">
                <a href="/menu.php" class="btn btn-secondary" style="width:100%;justify-content:center;font-size:.82rem;">
                    ← Continue Shopping
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
var ITEM_PRICES = <?= json_encode(array_combine(
    array_column($cartItems, 'item_id'),
    array_map(function($ci) { return $ci['price'] + $ci['extra_price']; }, $cartItems)
)) ?>;
var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

function updateQty(id, qty) {
    if (qty < 1) { removeItem(id); return; }
    if (qty > 99) qty = 99;
    fetch('/user/cart_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=update&menu_item_id=' + id + '&quantity=' + qty + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'ok') {
            var qEl = document.getElementById('qty-' + id);
            var sEl = document.getElementById('sub-' + id);
            if (qEl) qEl.textContent = qty;
            var price = parseFloat(ITEM_PRICES[id]) || 0;
            if (sEl) sEl.textContent = 'Birr ' + (price * qty).toFixed(2);
        }
    });
}

function removeItem(id) {
    fetch('/user/cart_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=remove&menu_item_id=' + id + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.status === 'ok') {
            var row = document.getElementById('cart-row-' + id);
            if (row) {
                row.style.transition = 'opacity .3s';
                row.style.opacity = '0';
                setTimeout(function() {
                    row.remove();
                    var list = document.getElementById('cartList');
                    if (list && list.children.length === 0) window.location.reload();
                    var badge = document.getElementById('navCartBadge');
                    if (badge) badge.textContent = Math.max(0, parseInt(badge.textContent || '0') - 1);
                }, 300);
            }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
