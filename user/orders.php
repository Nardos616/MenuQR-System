<?php
// ============================================================
// MenuQR - My Orders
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
    "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC"
);
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>My Orders</h1>
    <p>Track and review all your past and current orders.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/dashboard.php">Dashboard</a>
        <span class="breadcrumb-sep">›</span>
        <span>My Orders</span>
    </div>

    <?php if (empty($orders)): ?>
    <div style="text-align:center;padding:4rem 1.5rem;background:#fff;border:1px solid var(--border);border-radius:var(--radius);">
        <p style="font-size:3rem;margin-bottom:.75rem;">📭</p>
        <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-sec);margin-bottom:.4rem;">No orders yet</h3>
        <p style="font-size:.875rem;color:var(--text-muted);margin-bottom:1.25rem;">Place your first order and it will appear here.</p>
        <a href="/menu.php" class="btn btn-primary">Browse Menu</a>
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
                <?php foreach ($orders as $ord): ?>
                <tr>
                    <td><strong><?= e($ord['order_number']) ?></strong></td>
                    <td><?= e(date('M j, Y g:i A', strtotime($ord['created_at']))) ?></td>
                    <td><?= $ord['order_type'] === 'dine_in' ? '🪑 Dine-In' : '🥡 Takeaway' ?></td>
                    <td><strong>Birr <?= number_format((float)$ord['total_amount'], 2) ?></strong></td>
                    <td><span class="badge badge-<?= e($ord['status']) ?>"><?= e(ucfirst($ord['status'])) ?></span></td>
                    <td>
                        <a href="/user/order_track.php?id=<?= (int)$ord['id'] ?>" class="btn btn-secondary btn-sm">
                            View Details
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
