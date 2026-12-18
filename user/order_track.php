<?php
// ============================================================
// MenuQR - Order Tracking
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

$userId  = (int)$_SESSION['user_id'];
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header('Location: /user/orders.php');
    exit;
}

// Ownership check
$orderStmt = $pdo->prepare(
    "SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1"
);
$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch();

if (!$order) {
    header('Location: /user/orders.php');
    exit;
}

// Order items with customizations
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$orderId]);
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

// Status progression
$statusSteps = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];
$stepLabels  = ['Order Placed', 'Confirmed', 'Preparing', 'Ready', 'Completed'];

$currentStatus  = $order['status'];
$isCancelled    = $currentStatus === 'cancelled';
$currentIndex   = array_search($currentStatus, $statusSteps);
if ($currentIndex === false) $currentIndex = -1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order <?= e($order['order_number']) ?> – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>Track Order</h1>
    <p><?= e($order['order_number']) ?></p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/orders.php">My Orders</a>
        <span class="breadcrumb-sep">›</span>
        <span><?= e($order['order_number']) ?></span>
    </div>

    <?php if ($isCancelled): ?>
    <div class="cancelled-banner">
        <svg viewBox="0 0 24 24"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
        <div>
            <h4>Order Cancelled</h4>
            <p>This order has been cancelled. If you have questions, please contact us.</p>
        </div>
    </div>
    <?php else: ?>
    <!-- Progress stepper -->
    <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius);margin-bottom:1.5rem;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);">
            <strong style="font-size:.9rem;">Order Progress</strong>
        </div>
        <div class="order-stepper">
            <?php foreach ($statusSteps as $i => $step): ?>
            <?php
            $stepClass = '';
            if ($i < $currentIndex)       $stepClass = 'done';
            elseif ($i === $currentIndex) $stepClass = 'active';
            ?>
            <div class="stepper-step <?= $stepClass ?>">
                <div class="stepper-dot">
                    <?php if ($i < $currentIndex): ?>
                        <svg viewBox="0 0 24 24" style="width:16px;height:16px;fill:currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                    <?php else: ?>
                        <?= $i + 1 ?>
                    <?php endif; ?>
                </div>
                <div class="stepper-label"><?= e($stepLabels[$i]) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Order details -->
    <div class="order-info-grid" style="margin-bottom:1.5rem;">
        <div class="order-info-card">
            <div class="label">Order Number</div>
            <div class="value"><?= e($order['order_number']) ?></div>
        </div>
        <div class="order-info-card">
            <div class="label">Type</div>
            <div class="value"><?= $order['order_type'] === 'dine_in' ? '🪑 Dine-In' : '🥡 Takeaway' ?></div>
        </div>
        <?php if ($order['order_type'] === 'dine_in' && $order['table_number']): ?>
        <div class="order-info-card">
            <div class="label">Table</div>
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
            <div class="label">Placed</div>
            <div class="value"><?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></div>
        </div>
    </div>

    <!-- Items -->
    <h3 style="font-size:1rem;font-weight:800;color:var(--dark);margin-bottom:.75rem;">Items</h3>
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

    <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <a href="/user/orders.php" class="btn btn-secondary">← My Orders</a>
        <a href="/menu.php" class="btn btn-secondary">Back to Menu</a>
    </div>
</div>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
