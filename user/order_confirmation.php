<?php
// ============================================================
// MenuQR - Order Confirmation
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

$userId      = (int)$_SESSION['user_id'];
$orderNumber = trim($_GET['order_number'] ?? '');

if ($orderNumber === '') {
    header('Location: /user/orders.php');
    exit;
}

// Ownership check
$orderStmt = $pdo->prepare(
    "SELECT * FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1"
);
$orderStmt->execute([$orderNumber, $userId]);
$order = $orderStmt->fetch();

if (!$order) {
    header('Location: /user/orders.php');
    exit;
}

// Order items with customizations
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$orderItems = $itemsStmt->fetchAll();
// Fetch customizations for each item
$custStmt = $pdo->prepare(
    "SELECT group_name, option_name, extra_price FROM order_item_customizations WHERE order_item_id = ?"
);
foreach ($orderItems as &$oi) {
    $custStmt->execute([(int)$oi['id']]);
    $oi['customizations'] = $custStmt->fetchAll();
}
unset($oi);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="section">

    <!-- Success banner -->
    <div class="confirmation-banner">
        <div class="check-circle">✓</div>
        <h2>Order Placed!</h2>
        <p>Your order has been received. We'll start preparing it shortly.</p>
    </div>

    <!-- Order info -->
    <div class="order-info-grid">
        <div class="order-info-card">
            <div class="label">Order Number</div>
            <div class="value"><?= e($order['order_number']) ?></div>
        </div>
        <div class="order-info-card">
            <div class="label">Order Type</div>
            <div class="value"><?= $order['order_type'] === 'dine_in' ? '🪑 Dine-In' : '🥡 Takeaway' ?></div>
        </div>
        <?php if ($order['order_type'] === 'dine_in' && $order['table_number']): ?>
        <div class="order-info-card">
            <div class="label">Table Number</div>
            <div class="value"><?= e($order['table_number']) ?></div>
        </div>
        <?php else: ?>
        <div class="order-info-card">
            <div class="label">Customer</div>
            <div class="value"><?= e($order['customer_name']) ?></div>
        </div>
        <div class="order-info-card">
            <div class="label">Phone</div>
            <div class="value"><?= e($order['customer_phone']) ?></div>
        </div>
        <?php endif; ?>
        <div class="order-info-card">
            <div class="label">Status</div>
            <div class="value"><span class="badge badge-<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></div>
        </div>
        <div class="order-info-card">
            <div class="label">Date</div>
            <div class="value"><?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></div>
        </div>
    </div>

    <!-- Items -->
    <h3 style="font-size:1rem;font-weight:800;color:var(--dark);margin-bottom:.75rem;">Items Ordered</h3>
    <div class="data-table-wrap" style="margin-bottom:1.5rem;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orderItems as $oi): ?>
                <tr>
                    <td>
                        <?= e($oi['item_name']) ?>
                        <?php if (!empty($oi['customizations'])): ?>
                        <div class="order-customizations">
                            <?php foreach ($oi['customizations'] as $oc): ?>
                            <div><?= e($oc['group_name']) ?>: <?= e($oc['option_name']) ?><?= (float)$oc['extra_price'] > 0 ? ' (+' . number_format((float)$oc['extra_price'], 2) . ' Birr)' : '' ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$oi['quantity'] ?></td>
                    <td>Birr <?= number_format((float)$oi['unit_price'], 2) ?></td>
                    <td><strong>Birr <?= number_format((float)$oi['subtotal'], 2) ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;font-weight:700;">Total</td>
                    <td><strong>Birr <?= number_format((float)$order['total_amount'], 2) ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <?php if ($order['special_instructions']): ?>
    <div style="background:#fffbeb;border:1px solid #fef08a;border-radius:var(--radius);padding:1rem;margin-bottom:1.5rem;">
        <strong style="font-size:.82rem;text-transform:uppercase;letter-spacing:.5px;color:#a16207;">Special Instructions</strong>
        <p style="font-size:.88rem;color:#78350f;margin-top:.35rem;"><?= e($order['special_instructions']) ?></p>
    </div>
    <?php endif; ?>

    <!-- Actions -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <a href="/user/order_track.php?id=<?= (int)$order['id'] ?>" class="btn btn-primary">
            Track Order
        </a>
        <a href="/user/orders.php" class="btn btn-secondary">My Orders</a>
        <a href="/menu.php" class="btn btn-secondary">Back to Menu</a>
    </div>

</div>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
