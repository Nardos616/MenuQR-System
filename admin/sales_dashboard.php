<?php
// ============================================================
// MenuQR - Sales Dashboard
// All revenue figures exclude cancelled orders.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Period selection (GET param, default = month) ---------
$period = $_GET['period'] ?? 'month';
$validPeriods = ['today', 'week', 'month', 'year', 'all'];
if (!in_array($period, $validPeriods)) $period = 'month';

// Build date constraint for the chosen period
switch ($period) {
    case 'today': $dateWhere = "AND DATE(o.created_at) = CURDATE()";          break;
    case 'week':  $dateWhere = "AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";  break;
    case 'month': $dateWhere = "AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"; break;
    case 'year':  $dateWhere = "AND o.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)"; break;
    default:      $dateWhere = "";
}

// Non-cancelled filter used throughout
$statusFilter = "o.status NOT IN ('cancelled')";

// ── KPI: total revenue & orders in period ------------------
$kpiStmt = $pdo->query(
    "SELECT
        COALESCE(SUM(o.total_amount), 0)   AS total_revenue,
        COUNT(o.id)                         AS total_orders
     FROM orders o
     WHERE $statusFilter $dateWhere"
);
$kpi = $kpiStmt->fetch();
$totalRevenue = (float)$kpi['total_revenue'];
$totalOrders  = (int)$kpi['total_orders'];
$avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

// ── KPI: total registered customers -----------------------
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// ── KPI: new customers this month -------------------------
$newCustomers = (int)$pdo->query(
    "SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
)->fetchColumn();

// ── Revenue trend: daily totals for the period ------------
switch ($period) {
    case 'today': $trendGroup = "HOUR(o.created_at)";
                  $trendLabel = "HOUR(o.created_at)"; break;
    case 'week':  $trendGroup = "DATE(o.created_at)";
                  $trendLabel = "DATE(o.created_at)"; break;
    case 'year':  $trendGroup = "DATE_FORMAT(o.created_at,'%Y-%m')";
                  $trendLabel = "DATE_FORMAT(o.created_at,'%Y-%m')"; break;
    default:      $trendGroup = "DATE(o.created_at)";
                  $trendLabel = "DATE(o.created_at)"; break;
}

$trendStmt = $pdo->query(
    "SELECT
         $trendLabel AS label,
         COALESCE(SUM(o.total_amount), 0) AS revenue,
         COUNT(o.id) AS order_count
     FROM orders o
     WHERE $statusFilter $dateWhere
     GROUP BY $trendGroup
     ORDER BY MIN(o.created_at) ASC
     LIMIT 60"
);
$trendData = $trendStmt->fetchAll();

// For the year period, convert '%Y-%m' labels to readable month names (e.g. "Dec 2026")
if ($period === 'year') {
    $trendData = array_map(function($row) {
        $row['label'] = date('M Y', strtotime($row['label'] . '-01'));
        return $row;
    }, $trendData);
}
// For the today period, format hour integer to HH:00 (e.g. 9 → "09:00")
if ($period === 'today') {
    $trendData = array_map(function($row) {
        $row['label'] = str_pad((int)$row['label'], 2, '0', STR_PAD_LEFT) . ':00';
        return $row;
    }, $trendData);
}

// ── Order status breakdown (all time) ---------------------
$statusStmt = $pdo->query(
    "SELECT status, COUNT(*) AS cnt
     FROM orders
     GROUP BY status
     ORDER BY FIELD(status,'pending','confirmed','preparing','ready','completed','cancelled')"
);
$statusRows  = $statusStmt->fetchAll();
$totalAllOrders = array_sum(array_column($statusRows, 'cnt'));

// ── Best-selling items (by quantity, non-cancelled) -------
$bestStmt = $pdo->query(
    "SELECT
         oi.item_name,
         SUM(oi.quantity) AS qty_sold,
         SUM(oi.subtotal) AS revenue
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE $statusFilter $dateWhere
     GROUP BY oi.item_name
     ORDER BY qty_sold DESC
     LIMIT 10"
);
$bestItems = $bestStmt->fetchAll();
$maxQty = !empty($bestItems) ? (int)$bestItems[0]['qty_sold'] : 1;

// ── Sales by category (revenue, non-cancelled) ------------
$catStmt = $pdo->query(
    "SELECT
         COALESCE(c.category_name, 'Uncategorised') AS cat,
         SUM(oi.subtotal) AS revenue,
         SUM(oi.quantity) AS qty
     FROM order_items oi
     JOIN orders o     ON o.id = oi.order_id
     LEFT JOIN menu_items m ON m.id = oi.menu_item_id
     LEFT JOIN categories c ON c.id = m.category_id
     WHERE $statusFilter $dateWhere
     GROUP BY c.id
     ORDER BY revenue DESC
     LIMIT 8"
);
$catSales = $catStmt->fetchAll();
$maxCatRev = !empty($catSales) ? (float)$catSales[0]['revenue'] : 1;

// ── Recent 10 orders (all statuses) -----------------------
$recentStmt = $pdo->query(
    "SELECT o.id, o.order_number, o.order_type, o.total_amount, o.status,
            o.created_at,
            COALESCE(u.full_name, o.customer_name) AS customer
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC
     LIMIT 10"
);
$recentOrders = $recentStmt->fetchAll();

// ── Status colour map -------------------------------------
$statusColors = [
    'pending'   => '#f59e0b',
    'confirmed' => '#3b82f6',
    'preparing' => '#f97316',
    'ready'     => '#22c55e',
    'completed' => '#64748b',
    'cancelled' => '#e94560',
];

$activePage  = 'sales';
$topbarTitle = 'Sales Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Dashboard – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <!-- Page heading + period selector -->
        <div class="page-toolbar" style="margin-bottom:1.25rem;">
            <div class="page-heading">
                <h1>Sales Dashboard</h1>
                <p>Revenue and order analytics for <strong><?= match($period) {
                    'today' => 'Today',
                    'week'  => 'Last 7 days',
                    'month' => 'Last 30 days',
                    'year'  => 'Last 12 months',
                    default => 'All time',
                } ?></strong></p>
            </div>
        </div>

        <!-- Period filter tabs -->
        <div class="period-tabs">
            <?php foreach (['today'=>'Today','week'=>'7 Days','month'=>'30 Days','year'=>'12 Months','all'=>'All Time'] as $k=>$label): ?>
                <a href="?period=<?= $k ?>"
                   class="period-tab <?= $period === $k ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- ── KPI cards ───────────────────────────────────── -->
        <div class="kpi-grid">

            <!-- Total Revenue -->
            <div class="kpi-card kc-green">
                <svg class="kpi-icon" viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-value">Birr <?= number_format($totalRevenue, 0) ?></div>
                <div class="kpi-sub">Completed & active orders</div>
            </div>

            <!-- Total Orders -->
            <div class="kpi-card kc-blue">
                <svg class="kpi-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/></svg>
                <div class="kpi-label">Total Orders</div>
                <div class="kpi-value"><?= number_format($totalOrders) ?></div>
                <div class="kpi-sub">Excluding cancelled</div>
            </div>

            <!-- Average Order Value -->
            <div class="kpi-card kc-purple">
                <svg class="kpi-icon" viewBox="0 0 24 24"><path d="M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zM16.2 13h2.8v6h-2.8v-6z"/></svg>
                <div class="kpi-label">Avg Order Value</div>
                <div class="kpi-value">Birr <?= number_format($avgOrderValue, 0) ?></div>
                <div class="kpi-sub">Revenue ÷ orders</div>
            </div>

            <!-- Total Customers -->
            <div class="kpi-card kc-orange">
                <svg class="kpi-icon" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                <div class="kpi-label">Total Customers</div>
                <div class="kpi-value"><?= number_format($totalCustomers) ?></div>
                <div class="kpi-sub"><?= $newCustomers ?> new this month</div>
            </div>

            <!-- New Customers -->
            <div class="kpi-card kc-red">
                <svg class="kpi-icon" viewBox="0 0 24 24"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                <div class="kpi-label">New Customers</div>
                <div class="kpi-value"><?= number_format($newCustomers) ?></div>
                <div class="kpi-sub">Registered last 30 days</div>
            </div>

        </div>

        <!-- ── Revenue trend chart + Order status ──────────── -->
        <div class="sales-grid-3" style="margin-bottom:1.5rem;">

            <!-- Revenue trend -->
            <div class="sales-card">
                <div class="sales-card-header">
                    <div class="sales-card-title">
                        <svg viewBox="0 0 24 24"><path d="M3.5 18.5l6-6 4 4L22 6.92 20.59 5.5l-7.09 8-4-4L2 17l1.5 1.5z"/></svg>
                        Revenue Trend
                    </div>
                    <span class="card-badge"><?= count($trendData) ?> data points</span>
                </div>
                <div class="sales-card-body" style="padding-bottom:.75rem;">
                    <?php if (empty($trendData)): ?>
                        <div class="no-data">No orders in this period yet.</div>
                    <?php else: ?>
                        <canvas id="revenueChart"></canvas>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order status breakdown -->
            <div class="sales-card">
                <div class="sales-card-header">
                    <div class="sales-card-title">
                        <svg viewBox="0 0 24 24"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2z"/></svg>
                        Order Status
                    </div>
                    <span class="card-badge"><?= $totalAllOrders ?> total</span>
                </div>
                <div class="sales-card-body">
                    <?php if (empty($statusRows)): ?>
                        <div class="no-data">No orders yet.</div>
                    <?php else: ?>
                        <!-- Mini donut SVG -->
                        <?php
                        $donutRadius = 40; $cx = 60; $cy = 60;
                        $circumference = 2 * M_PI * $donutRadius;
                        $offset = 0;
                        $donutSegments = [];
                        foreach ($statusRows as $sr) {
                            $pct = $totalAllOrders > 0 ? $sr['cnt'] / $totalAllOrders : 0;
                            $donutSegments[] = [
                                'pct'    => $pct,
                                'color'  => $statusColors[$sr['status']] ?? '#94a3b8',
                                'offset' => $offset,
                                'status' => $sr['status'],
                                'cnt'    => $sr['cnt'],
                            ];
                            $offset += $pct;
                        }
                        ?>
                        <svg viewBox="0 0 120 120" width="110" height="110"
                             style="display:block;margin:0 auto 1rem;transform:rotate(-90deg);">
                            <?php foreach ($donutSegments as $seg): ?>
                            <circle cx="<?= $cx ?>" cy="<?= $cy ?>"
                                    r="<?= $donutRadius ?>"
                                    fill="none"
                                    stroke="<?= $seg['color'] ?>"
                                    stroke-width="20"
                                    stroke-dasharray="<?= $seg['pct'] * $circumference ?> <?= $circumference ?>"
                                    stroke-dashoffset="-<?= $seg['offset'] * $circumference ?>"/>
                            <?php endforeach; ?>
                        </svg>
                        <div class="status-list">
                            <?php foreach ($statusRows as $sr): ?>
                            <div class="status-row">
                                <span class="status-dot"
                                      style="background:<?= $statusColors[$sr['status']] ?? '#94a3b8' ?>"></span>
                                <span class="status-label"><?= ucfirst(e($sr['status'])) ?></span>
                                <span class="status-count"><?= (int)$sr['cnt'] ?></span>
                                <span class="status-pct">
                                    <?= $totalAllOrders > 0 ? number_format($sr['cnt'] / $totalAllOrders * 100, 1) : '0' ?>%
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sales by category -->
            <div class="sales-card">
                <div class="sales-card-header">
                    <div class="sales-card-title">
                        <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                        Sales by Category
                    </div>
                </div>
                <div class="sales-card-body">
                    <?php if (empty($catSales)): ?>
                        <div class="no-data">No sales data yet.</div>
                    <?php else: ?>
                        <div class="bar-list">
                            <?php foreach ($catSales as $cat): ?>
                            <div class="bar-row">
                                <div class="bar-meta">
                                    <span class="bar-name"><?= e($cat['cat']) ?></span>
                                    <span class="bar-val">Birr <?= number_format((float)$cat['revenue'], 0) ?></span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill bf-blue"
                                         style="width:<?= $maxCatRev > 0 ? round((float)$cat['revenue'] / $maxCatRev * 100, 1) : 0 ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- ── Best-selling items + Recent orders ──────────── -->
        <div class="sales-grid-2">

            <!-- Best sellers -->
            <div class="sales-card">
                <div class="sales-card-header">
                    <div class="sales-card-title">
                        <svg viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.62L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                        Best-Selling Items
                    </div>
                    <span class="card-badge">Top <?= count($bestItems) ?></span>
                </div>
                <div class="sales-card-body">
                    <?php if (empty($bestItems)): ?>
                        <div class="no-data">No sales data for this period.</div>
                    <?php else: ?>
                        <div class="bar-list">
                            <?php foreach ($bestItems as $bi): ?>
                            <div class="bar-row">
                                <div class="bar-meta">
                                    <span class="bar-name"><?= e($bi['item_name']) ?></span>
                                    <span class="bar-val"><?= (int)$bi['qty_sold'] ?> sold · Birr <?= number_format((float)$bi['revenue'], 0) ?></span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill"
                                         style="width:<?= $maxQty > 0 ? round((int)$bi['qty_sold'] / $maxQty * 100, 1) : 0 ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent orders -->
            <div class="sales-card">
                <div class="sales-card-header">
                    <div class="sales-card-title">
                        <svg viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg>
                        Recent Orders
                    </div>
                    <a href="/admin/orders.php" class="section-link" style="font-size:.78rem;">
                        View all →
                    </a>
                </div>
                <div class="data-table-wrap" style="border:none;border-radius:0;box-shadow:none;">
                    <?php if (empty($recentOrders)): ?>
                        <div class="no-data">No orders yet.</div>
                    <?php else: ?>
                        <table class="mini-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Type</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td><strong><?= e($ord['order_number']) ?></strong>
                                        <div style="font-size:.7rem;color:var(--text-muted);">
                                            <?= date('M j, g:i A', strtotime($ord['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                        <?= e($ord['customer']) ?>
                                    </td>
                                    <td><?= $ord['order_type'] === 'dine_in' ? '🪑' : '🥡' ?></td>
                                    <td><strong>Birr <?= number_format((float)$ord['total_amount'], 0) ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?= e($ord['status']) ?>">
                                            <?= ucfirst(e($ord['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </main>
</div>

<!-- Revenue trend chart (pure Canvas — no external library) -->
<?php if (!empty($trendData)): ?>
<script>
(function() {
    var canvas = document.getElementById('revenueChart');
    if (!canvas) return;

    // Raw data from PHP
    var labels  = <?= json_encode(array_column($trendData, 'label')) ?>;
    var values  = <?= json_encode(array_map(fn($r) => (float)$r['revenue'], $trendData)) ?>;

    var isDark  = document.documentElement.getAttribute('data-theme') === 'dark';
    var accent  = '#e94560';
    var gridCol = isDark ? '#30363d' : '#e2e8f0';
    var textCol = isDark ? '#8b949e' : '#94a3b8';
    var fillTop = isDark ? 'rgba(233,69,96,.35)' : 'rgba(233,69,96,.18)';
    var fillBot = isDark ? 'rgba(233,69,96,.02)' : 'rgba(233,69,96,.01)';

    var dpr  = window.devicePixelRatio || 1;
    var W    = canvas.offsetWidth  || 600;
    var H    = 220;
    canvas.width  = W * dpr;
    canvas.height = H * dpr;
    canvas.style.width  = W + 'px';
    canvas.style.height = H + 'px';

    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    var padL = 60, padR = 16, padT = 16, padB = 36;
    var chartW = W - padL - padR;
    var chartH = H - padT - padB;

    var maxVal = Math.max.apply(null, values) || 1;
    var step   = chartW / Math.max(values.length - 1, 1);

    // Grid lines (5 horizontal)
    ctx.strokeStyle = gridCol;
    ctx.lineWidth   = 1;
    for (var i = 0; i <= 4; i++) {
        var y = padT + (chartH / 4) * i;
        ctx.beginPath();
        ctx.moveTo(padL, y);
        ctx.lineTo(W - padR, y);
        ctx.stroke();
        // Y-axis label
        var v = maxVal * (1 - i / 4);
        ctx.fillStyle = textCol;
        ctx.font = '10px Segoe UI, sans-serif';
        ctx.textAlign = 'right';
        ctx.fillText(v >= 1000 ? Math.round(v/1000) + 'k' : Math.round(v), padL - 6, y + 4);
    }

    // Build path points
    var points = values.map(function(v, i) {
        return {
            x: padL + i * step,
            y: padT + chartH * (1 - v / maxVal),
        };
    });

    // Fill gradient
    var grad = ctx.createLinearGradient(0, padT, 0, padT + chartH);
    grad.addColorStop(0, fillTop);
    grad.addColorStop(1, fillBot);

    ctx.beginPath();
    ctx.moveTo(points[0].x, points[0].y);
    for (var j = 1; j < points.length; j++) {
        // Smooth curve using control points
        var cp = {
            x: (points[j-1].x + points[j].x) / 2,
            y: (points[j-1].y + points[j].y) / 2,
        };
        ctx.quadraticCurveTo(points[j-1].x, points[j-1].y, cp.x, cp.y);
    }
    ctx.lineTo(points[points.length-1].x, points[points.length-1].y);
    ctx.lineTo(points[points.length-1].x, padT + chartH);
    ctx.lineTo(points[0].x, padT + chartH);
    ctx.closePath();
    ctx.fillStyle = grad;
    ctx.fill();

    // Line
    ctx.beginPath();
    ctx.strokeStyle = accent;
    ctx.lineWidth   = 2.5;
    ctx.lineJoin    = 'round';
    ctx.moveTo(points[0].x, points[0].y);
    for (var k = 1; k < points.length; k++) {
        var cp2 = {
            x: (points[k-1].x + points[k].x) / 2,
            y: (points[k-1].y + points[k].y) / 2,
        };
        ctx.quadraticCurveTo(points[k-1].x, points[k-1].y, cp2.x, cp2.y);
    }
    ctx.lineTo(points[points.length-1].x, points[points.length-1].y);
    ctx.stroke();

    // X-axis labels (show at most 7 evenly spaced)
    var labelStep = Math.ceil(labels.length / 7);
    ctx.fillStyle  = textCol;
    ctx.font       = '10px Segoe UI, sans-serif';
    ctx.textAlign  = 'center';
    for (var l = 0; l < labels.length; l += labelStep) {
        ctx.fillText(
            String(labels[l]).substring(0, 10),
            points[l].x,
            H - 6
        );
    }

    // Dot on last point
    var last = points[points.length - 1];
    ctx.beginPath();
    ctx.arc(last.x, last.y, 4, 0, Math.PI * 2);
    ctx.fillStyle = accent;
    ctx.fill();
    ctx.strokeStyle = isDark ? '#161b22' : '#fff';
    ctx.lineWidth = 2;
    ctx.stroke();
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
