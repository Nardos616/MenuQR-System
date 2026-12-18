<?php
// ============================================================
// MenuQR - Sales Overview  (Phase 6: polished final version)
// All revenue figures are from completed orders only.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// ── 1. Total Revenue & completed order count ──────────────
$revenueStmt = $pdo->query(
    "SELECT COALESCE(SUM(total_amount),0) AS total_revenue,
            COUNT(id)                      AS completed_orders
     FROM orders WHERE status = 'completed'"
);
$revenueRow      = $revenueStmt->fetch();
$totalRevenue    = (float) $revenueRow['total_revenue'];
$completedOrders = (int)   $revenueRow['completed_orders'];

// ── 2. Order status breakdown ─────────────────────────────
$orderCountStmt = $pdo->query(
    "SELECT COUNT(*)                                       AS total,
            SUM(status = 'completed')                      AS completed,
            SUM(status = 'cancelled')                      AS cancelled,
            SUM(status NOT IN ('completed','cancelled'))    AS active
     FROM orders"
);
$orderCounts     = $orderCountStmt->fetch();
$totalOrders     = (int) $orderCounts['total'];
$activeOrders    = (int) $orderCounts['active'];
$cancelledOrders = (int) $orderCounts['cancelled'];

// ── 3. Average order value ────────────────────────────────
$avgOrderValue = $completedOrders > 0 ? $totalRevenue / $completedOrders : 0.0;

// ── 4. Customer counts ────────────────────────────────────
$customerStmt = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS new_this_month
     FROM users"
);
$customerRow    = $customerStmt->fetch();
$totalCustomers = (int) $customerRow['total'];
$newCustomers   = (int) $customerRow['new_this_month'];

// ── 5. Month-over-month revenue comparison ────────────────
$monthStmt = $pdo->query(
    "SELECT
         COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(NOW(),'%Y-%m-01')
                           THEN total_amount END), 0) AS this_month,
         COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(DATE_SUB(NOW(),INTERVAL 1 MONTH),'%Y-%m-01')
                            AND created_at <  DATE_FORMAT(NOW(),'%Y-%m-01')
                           THEN total_amount END), 0) AS last_month
     FROM orders WHERE status = 'completed'"
);
$monthRow         = $monthStmt->fetch();
$revenueThisMonth = (float) $monthRow['this_month'];
$revenueLastMonth = (float) $monthRow['last_month'];
$momChange        = $revenueLastMonth > 0
    ? (($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100
    : null;

// ── 6. Revenue chart data ─────────────────────────────────
$chartRange = $_GET['range'] ?? '30d';
if (!in_array($chartRange, ['today','7d','30d','year'])) $chartRange = '30d';

switch ($chartRange) {
    case 'today':
        // GROUP BY and ORDER BY both use HOUR() — no raw column outside aggregate
        $chartSql   = "SELECT DATE_FORMAT(MIN(created_at),'%H:00') AS label,
                              COALESCE(SUM(total_amount),0) AS revenue, COUNT(*) AS orders
                       FROM orders WHERE status='completed' AND DATE(created_at)=CURDATE()
                       GROUP BY HOUR(created_at) ORDER BY HOUR(created_at)";
        $chartTitle = "Today's Revenue (hourly)"; break;
    case '7d':
        // ORDER BY uses same DATE() expression as GROUP BY
        $chartSql   = "SELECT DATE_FORMAT(MIN(created_at),'%a %d') AS label,
                              COALESCE(SUM(total_amount),0) AS revenue, COUNT(*) AS orders
                       FROM orders WHERE status='completed'
                         AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                       GROUP BY DATE(created_at) ORDER BY DATE(MIN(created_at))";
        $chartTitle = 'Revenue — Last 7 Days'; break;
    case 'year':
        // ORDER BY uses MIN(created_at) — safe with ONLY_FULL_GROUP_BY
        $chartSql   = "SELECT DATE_FORMAT(MIN(created_at),'%b %Y') AS label,
                              COALESCE(SUM(total_amount),0) AS revenue, COUNT(*) AS orders
                       FROM orders WHERE status='completed'
                         AND created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
                       GROUP BY DATE_FORMAT(created_at,'%Y-%m')
                       ORDER BY DATE_FORMAT(MIN(created_at),'%Y-%m')";
        $chartTitle = 'Revenue — Last 12 Months'; break;
    default: // 30d
        // ORDER BY uses same DATE() expression as GROUP BY
        $chartSql   = "SELECT DATE_FORMAT(MIN(created_at),'%d %b') AS label,
                              COALESCE(SUM(total_amount),0) AS revenue, COUNT(*) AS orders
                       FROM orders WHERE status='completed'
                         AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
                       GROUP BY DATE(created_at) ORDER BY DATE(MIN(created_at))";
        $chartTitle = 'Revenue — Last 30 Days'; break;
}
$chartRows     = $pdo->query($chartSql)->fetchAll();
$chartLabels   = array_column($chartRows, 'label');
$chartRevenue  = array_map(fn($r) => (float)$r['revenue'], $chartRows);
$chartOrders   = array_map(fn($r) => (int)$r['orders'],    $chartRows);
$chartMaxRev   = !empty($chartRevenue) ? max($chartRevenue) : 0;
$chartTotalRev = array_sum($chartRevenue);
$chartTotalOrd = array_sum($chartOrders);

// ── 7. Best-selling items (top 5 by qty, completed only) ──
$bestStmt = $pdo->query(
    "SELECT oi.item_name,
            COALESCE(c.category_name,'Uncategorised') AS category_name,
            m.image,
            SUM(oi.quantity) AS qty_sold,
            SUM(oi.subtotal) AS revenue
     FROM order_items oi
     JOIN orders o          ON o.id  = oi.order_id
     LEFT JOIN menu_items m ON m.id  = oi.menu_item_id
     LEFT JOIN categories c ON c.id  = m.category_id
     WHERE o.status = 'completed'
     GROUP BY oi.item_name, m.image, c.category_name
     ORDER BY qty_sold DESC, revenue DESC
     LIMIT 5"
);
$bestItems  = $bestStmt->fetchAll();
$bestMaxQty = !empty($bestItems) ? (int)$bestItems[0]['qty_sold'] : 1;

// ── 8. Recent orders (5 newest, all statuses) ─────────────
$recentStmt = $pdo->query(
    "SELECT o.id, o.order_number, o.order_type, o.total_amount, o.status, o.created_at,
            COALESCE(u.full_name, o.customer_name) AS customer_name
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 5"
);
$recentOrders = $recentStmt->fetchAll();

// ── 9. Sales by category (completed, revenue desc) ────────
$catStmt = $pdo->query(
    "SELECT COALESCE(c.category_name,'Uncategorised') AS category_name,
            SUM(oi.quantity) AS qty_sold,
            SUM(oi.subtotal) AS revenue
     FROM order_items oi
     JOIN orders o          ON o.id = oi.order_id
     LEFT JOIN menu_items m ON m.id = oi.menu_item_id
     LEFT JOIN categories c ON c.id = m.category_id
     WHERE o.status = 'completed'
     GROUP BY c.id ORDER BY revenue DESC"
);
$catRows      = $catStmt->fetchAll();
$catGrandTotal = array_sum(array_column($catRows, 'revenue'));
$catMaxRev     = !empty($catRows) ? (float)$catRows[0]['revenue'] : 1;

$activePage  = 'sales_overview';
$topbarTitle = 'Sales Overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Overview – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
/* ── Overview cards ───────────────────────────────────────── */
.ov-grid {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 1.25rem;
    margin-bottom: 1.75rem;
}
.ov-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1.4rem 1.5rem;
    position: relative;
    overflow: hidden;
    transition: box-shadow .2s, transform .2s;
}
.ov-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
/* coloured left stripe */
.ov-card::before {
    content:''; position:absolute; left:0; top:0; bottom:0;
    width:4px; border-radius:4px 0 0 4px;
}
.ov-green::before  { background:#22c55e; }
.ov-blue::before   { background:#3b82f6; }
.ov-purple::before { background:#a855f7; }
.ov-orange::before { background:#f59e0b; }

.ov-inner { display:flex; align-items:flex-start; gap:1rem; }
.ov-icon  {
    width:48px; height:48px; border-radius:12px;
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.ov-icon svg { width:24px; height:24px; fill:currentColor; }
.ov-green  .ov-icon { background:#dcfce7; color:#16a34a; }
.ov-blue   .ov-icon { background:#dbeafe; color:#2563eb; }
.ov-purple .ov-icon { background:#f3e8ff; color:#9333ea; }
.ov-orange .ov-icon { background:#fef9c3; color:#ca8a04; }

.ov-body { flex:1; min-width:0; }
.ov-label {
    font-size:.7rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--text-secondary); margin-bottom:.3rem;
}
.ov-value {
    font-size:1.75rem; font-weight:900; color:var(--text-primary);
    line-height:1; letter-spacing:-.5px; margin-bottom:.4rem;
}
.ov-pill {
    display:inline-flex; align-items:center; gap:.25rem;
    font-size:.7rem; font-weight:700; padding:.15rem .5rem; border-radius:999px;
    margin-bottom:.5rem;
}
.pill-up   { background:#dcfce7; color:#16a34a; }
.pill-down { background:#fee2e2; color:#dc2626; }
.pill-flat { background:var(--bg-page); color:var(--text-muted); }
.ov-break {
    margin-top:.55rem; padding-top:.55rem;
    border-top:1px solid var(--border);
    display:flex; gap:.85rem; flex-wrap:wrap;
}
.ov-break-item { font-size:.7rem; color:var(--text-muted); }
.ov-break-item strong { color:var(--text-secondary); }

/* ── Methodology note ────────────────────────────────────── */
.ov-note {
    background:var(--bg-card); border:1px solid var(--border);
    border-radius:var(--radius); padding:.85rem 1.25rem;
    font-size:.8rem; color:var(--text-secondary); line-height:1.6;
    margin-bottom:1.75rem; display:flex; align-items:flex-start; gap:.6rem;
}
.ov-note svg { width:15px; height:15px; fill:var(--brand-accent); flex-shrink:0; margin-top:2px; }
.ov-note code { background:var(--bg-page); border-radius:4px; padding:.1rem .35rem; font-size:.75rem; }

/* ── Shared section card ─────────────────────────────────── */
.s-card {
    background:var(--bg-card); border:1px solid var(--border);
    border-radius:var(--radius); box-shadow:var(--shadow-sm);
    overflow:hidden; margin-bottom:1.5rem;
}
.s-head {
    padding:.9rem 1.4rem; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; gap:.75rem;
    flex-wrap:wrap;
}
.s-title {
    font-size:.9rem; font-weight:700; color:var(--text-primary);
    display:flex; align-items:center; gap:.4rem;
}
.s-title svg { width:16px; height:16px; fill:var(--brand-accent); flex-shrink:0; }
.s-meta {
    font-size:.75rem; color:var(--text-muted);
    display:flex; gap:1rem; flex-wrap:wrap;
}
.s-meta strong { color:var(--text-secondary); }
.s-empty {
    text-align:center; padding:2.5rem 1rem;
    color:var(--text-muted); font-size:.85rem;
}
.s-empty svg { width:36px; height:36px; fill:var(--text-muted); opacity:.3; display:block; margin:0 auto .6rem; }

/* ── Chart range tabs ────────────────────────────────────── */
.range-row {
    display:flex; gap:.35rem; padding:.75rem 1.4rem;
    border-bottom:1px solid var(--border); background:var(--bg-page);
    flex-wrap:wrap;
}
.r-tab {
    padding:.3rem .8rem; border-radius:999px;
    border:1.5px solid var(--border); background:var(--bg-card);
    color:var(--text-secondary); font-size:.75rem; font-weight:600;
    text-decoration:none; transition:all .15s; white-space:nowrap;
}
.r-tab:hover  { border-color:var(--brand-accent); color:var(--brand-accent); }
.r-tab.active { background:var(--brand-accent); border-color:var(--brand-accent); color:#fff; }

/* Canvas */
.chart-wrap { padding:1.25rem 1.4rem 1rem; }
#revChart { width:100% !important; height:250px !important; display:block; }
.chart-empty {
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    height:200px; color:var(--text-muted); gap:.5rem; font-size:.85rem; text-align:center;
}
.chart-empty svg { width:36px; height:36px; fill:var(--text-muted); opacity:.35; }

/* Tooltip */
#cTip {
    position:fixed; background:var(--text-primary); color:var(--bg-card);
    font-size:.73rem; font-weight:600; padding:.4rem .7rem;
    border-radius:7px; pointer-events:none; white-space:nowrap;
    z-index:999; opacity:0; transition:opacity .12s; line-height:1.5;
}

/* ── Best-sellers ────────────────────────────────────────── */
.bs-row {
    display:grid;
    grid-template-columns: 30px 58px 1fr auto;
    align-items:center; gap:.85rem;
    padding:.85rem 1.4rem; border-bottom:1px solid var(--border);
    transition:background .15s;
}
.bs-row:last-child { border-bottom:none; }
.bs-row:hover { background:var(--bg-page); }

.bs-rank {
    width:28px; height:28px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-size:.7rem; font-weight:800; flex-shrink:0;
}
.r1 { background:#fef9c3; color:#a16207; }
.r2 { background:#f1f5f9; color:#475569; }
.r3 { background:#fff7ed; color:#9a3412; }
.r4,.r5 { background:var(--bg-page); color:var(--text-muted); }

.bs-img {
    width:52px; height:52px; border-radius:9px; object-fit:cover;
    border:1px solid var(--border); flex-shrink:0;
}
.bs-ph {
    width:52px; height:52px; border-radius:9px;
    background:var(--bg-page); border:1px solid var(--border);
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.bs-ph svg { width:22px; height:22px; fill:var(--text-muted); opacity:.4; }

.bs-info { min-width:0; }
.bs-name {
    font-size:.88rem; font-weight:700; color:var(--text-primary);
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
    margin-bottom:.15rem;
}
.bs-cat {
    font-size:.68rem; font-weight:700; color:var(--brand-accent);
    text-transform:uppercase; letter-spacing:.4px; margin-bottom:.35rem;
}
.bs-track { height:5px; background:var(--border); border-radius:999px; overflow:hidden; max-width:280px; }
.bs-fill  { height:100%; border-radius:999px; background:var(--brand-accent); }

.bs-stats { text-align:right; white-space:nowrap; }
.bs-qty   { font-size:1.1rem; font-weight:900; color:var(--text-primary); line-height:1.1; }
.bs-qlbl  { font-size:.65rem; color:var(--text-muted); font-weight:500; }
.bs-rev   { font-size:.75rem; font-weight:700; color:var(--text-secondary); margin-top:.12rem; }

/* ── Bottom two-column grid ──────────────────────────────── */
.two-col { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; margin-bottom:1.75rem; }

/* Recent orders table */
.ro-tbl { width:100%; border-collapse:collapse; font-size:.81rem; }
.ro-tbl th {
    padding:.55rem 1rem; text-align:left;
    font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
    color:var(--text-secondary); background:var(--bg-page);
    border-bottom:1px solid var(--border); white-space:nowrap;
}
.ro-tbl td {
    padding:.7rem 1rem; color:var(--text-primary);
    border-bottom:1px solid var(--border); vertical-align:middle;
}
.ro-tbl tr:last-child td { border-bottom:none; }
.ro-tbl tbody tr:hover td { background:var(--bg-page); }
.ro-num  { font-weight:700; }
.ro-when { font-size:.68rem; color:var(--text-muted); margin-top:.1rem; }
.ro-type { font-size:.72rem; color:var(--text-muted); }
.ro-amt  { font-weight:800; white-space:nowrap; }

/* Category rows */
.cat-row { padding:.8rem 1.4rem; border-bottom:1px solid var(--border); }
.cat-row:last-child { border-bottom:none; }
.cat-row:hover { background:var(--bg-page); }
.cat-top { display:flex; align-items:baseline; justify-content:space-between; gap:.5rem; margin-bottom:.25rem; }
.cat-name { font-size:.86rem; font-weight:700; color:var(--text-primary); }
.cat-rev  { font-size:.8rem; font-weight:800; color:var(--text-primary); white-space:nowrap; }
.cat-sub  { display:flex; align-items:center; justify-content:space-between; font-size:.7rem; color:var(--text-muted); margin-bottom:.35rem; }
.cat-pill { font-size:.67rem; font-weight:700; padding:.12rem .45rem; border-radius:999px; background:rgba(233,69,96,.1); color:var(--brand-accent); }
.cat-track { height:5px; background:var(--border); border-radius:999px; overflow:hidden; }
.cat-fill  { height:100%; border-radius:999px; background:var(--brand-accent); }

/* ── Bottom link card ────────────────────────────────────── */
.bottom-cta {
    text-align:center; padding:1.5rem;
    background:var(--bg-card); border:1px solid var(--border);
    border-radius:var(--radius); box-shadow:var(--shadow-sm);
    margin-bottom:1.75rem;
}
.bottom-cta p { font-size:.85rem; color:var(--text-secondary); margin-bottom:.8rem; }

/* ── Responsive ──────────────────────────────────────────── */
@media (max-width:1100px) { .ov-grid { grid-template-columns:repeat(2,1fr); } }
@media (max-width: 860px) { .two-col { grid-template-columns:1fr; } }
@media (max-width: 560px) {
    .ov-grid { grid-template-columns:1fr; }
    .bs-row  { grid-template-columns:28px 1fr auto; }
    .bs-img,.bs-ph { display:none; }
}

/* ── Dark mode ───────────────────────────────────────────── */
[data-theme="dark"] .ov-card   { background:#161b22; border-color:#30363d; }
[data-theme="dark"] .ov-value  { color:#e6edf3; }
[data-theme="dark"] .ov-green  .ov-icon { background:rgba(34,197,94,.15); color:#4ade80; }
[data-theme="dark"] .ov-blue   .ov-icon { background:rgba(59,130,246,.15); color:#60a5fa; }
[data-theme="dark"] .ov-purple .ov-icon { background:rgba(168,85,247,.15); color:#c084fc; }
[data-theme="dark"] .ov-orange .ov-icon { background:rgba(245,158,11,.15); color:#fbbf24; }
[data-theme="dark"] .pill-up   { background:rgba(34,197,94,.15); color:#4ade80; }
[data-theme="dark"] .pill-down { background:rgba(239,68,68,.15);  color:#f87171; }
[data-theme="dark"] .pill-flat { background:#1c2128; color:#8b949e; }
[data-theme="dark"] .ov-note   { background:#161b22; border-color:#30363d; }
[data-theme="dark"] .s-card    { background:#161b22; border-color:#30363d; }
[data-theme="dark"] .s-head    { border-bottom-color:#30363d; }
[data-theme="dark"] .s-title   { color:#e6edf3; }
[data-theme="dark"] .range-row { background:#0d1117; border-bottom-color:#30363d; }
[data-theme="dark"] .r-tab     { background:#161b22; border-color:#30363d; color:#8b949e; }
[data-theme="dark"] #cTip      { background:#e6edf3; color:#0d1117; }
[data-theme="dark"] .bs-row:hover { background:#1c2128; }
[data-theme="dark"] .bs-name   { color:#e6edf3; }
[data-theme="dark"] .bs-qty    { color:#e6edf3; }
[data-theme="dark"] .bs-ph     { background:#1c2128; border-color:#30363d; }
[data-theme="dark"] .bs-img    { border-color:#30363d; }
[data-theme="dark"] .r1 { background:rgba(161,98,7,.2); color:#fbbf24; }
[data-theme="dark"] .r2 { background:rgba(71,85,105,.2); color:#94a3b8; }
[data-theme="dark"] .r3 { background:rgba(154,52,18,.2); color:#fb923c; }
[data-theme="dark"] .r4,.r5 { background:#1c2128; color:#6e7681; }
[data-theme="dark"] .ro-tbl th { background:#0d1117; color:#8b949e; border-bottom-color:#30363d; }
[data-theme="dark"] .ro-tbl td { color:#e6edf3; border-bottom-color:#30363d; }
[data-theme="dark"] .ro-tbl tbody tr:hover td { background:#1c2128; }
[data-theme="dark"] .cat-name  { color:#e6edf3; }
[data-theme="dark"] .cat-rev   { color:#e6edf3; }
[data-theme="dark"] .cat-row   { border-bottom-color:#30363d; }
[data-theme="dark"] .cat-row:hover { background:#1c2128; }
[data-theme="dark"] .cat-track { background:#30363d; }
[data-theme="dark"] .bottom-cta { background:#161b22; border-color:#30363d; }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">
<?php require_once __DIR__ . '/includes/topbar.php'; ?>

<main class="page-body">

<!-- Page heading -->
<div class="page-toolbar" style="margin-bottom:1.5rem;">
    <div class="page-heading">
        <h1>Sales Overview</h1>
        <p>Revenue, orders, and customer analytics from real database records.</p>
    </div>
    <a href="/admin/sales_dashboard.php" class="btn btn-secondary" style="font-size:.82rem;">
        <svg viewBox="0 0 24 24" style="width:15px;height:15px;fill:currentColor;margin-right:.3rem;">
            <path d="M3.5 18.5l6-6 4 4L22 6.92 20.59 5.5l-7.09 8-4-4L2 17l1.5 1.5z"/>
        </svg>
        Full Dashboard
    </a>
</div>

<!-- Methodology note -->
<div class="ov-note">
    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
    <span><strong>Revenue</strong> and <strong>avg order value</strong> use orders with status
    <code>completed</code>. <strong>Total orders</strong> includes all statuses.
    <strong>Customers</strong> counts rows in the <code>users</code> table.</span>
</div>

<!-- ═══════════════════════════════════════════════════════
     KPI CARDS
═══════════════════════════════════════════════════════ -->
<div class="ov-grid">

    <!-- Total Revenue -->
    <div class="ov-card ov-green">
        <div class="ov-inner">
            <div class="ov-icon">
                <svg viewBox="0 0 24 24"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
            </div>
            <div class="ov-body">
                <div class="ov-label">Total Revenue</div>
                <div class="ov-value">Birr <?= number_format($totalRevenue, 0) ?></div>
                <?php if ($momChange !== null): ?>
                <span class="ov-pill <?= $momChange >= 0 ? 'pill-up' : 'pill-down' ?>">
                    <?= $momChange >= 0 ? '▲' : '▼' ?> <?= abs(round($momChange,1)) ?>% vs last month
                </span>
                <?php else: ?>
                <span class="ov-pill pill-flat">No prior month data</span>
                <?php endif; ?>
                <div class="ov-break">
                    <span class="ov-break-item">This month: <strong>Birr <?= number_format($revenueThisMonth,0) ?></strong></span>
                    <span class="ov-break-item">Last month: <strong>Birr <?= number_format($revenueLastMonth,0) ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Orders -->
    <div class="ov-card ov-blue">
        <div class="ov-inner">
            <div class="ov-icon">
                <svg viewBox="0 0 24 24"><path d="M18 17H6v-2h12v2zm0-4H6v-2h12v2zm0-4H6V7h12v2zM3 22l1.5-1.5L6 22l1.5-1.5L9 22l1.5-1.5L12 22l1.5-1.5L15 22l1.5-1.5L18 22l1.5-1.5L21 22V2l-1.5 1.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2 4.5 3.5 3 2v20z"/></svg>
            </div>
            <div class="ov-body">
                <div class="ov-label">Total Orders</div>
                <div class="ov-value"><?= number_format($totalOrders) ?></div>
                <span class="ov-pill pill-flat">All statuses</span>
                <div class="ov-break">
                    <span class="ov-break-item">Completed: <strong><?= number_format($completedOrders) ?></strong></span>
                    <span class="ov-break-item">Active: <strong><?= number_format($activeOrders) ?></strong></span>
                    <span class="ov-break-item">Cancelled: <strong><?= number_format($cancelledOrders) ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Average Order Value -->
    <div class="ov-card ov-purple">
        <div class="ov-inner">
            <div class="ov-icon">
                <svg viewBox="0 0 24 24"><path d="M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zM16.2 13h2.8v6h-2.8v-6z"/></svg>
            </div>
            <div class="ov-body">
                <div class="ov-label">Avg Order Value</div>
                <div class="ov-value">Birr <?= number_format($avgOrderValue, 0) ?></div>
                <span class="ov-pill pill-flat">Completed orders only</span>
                <div class="ov-break">
                    <span class="ov-break-item">Based on <strong><?= number_format($completedOrders) ?></strong> order<?= $completedOrders !== 1 ? 's' : '' ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Customers -->
    <div class="ov-card ov-orange">
        <div class="ov-inner">
            <div class="ov-icon">
                <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            </div>
            <div class="ov-body">
                <div class="ov-label">Total Customers</div>
                <div class="ov-value"><?= number_format($totalCustomers) ?></div>
                <span class="ov-pill <?= $newCustomers > 0 ? 'pill-up' : 'pill-flat' ?>">
                    <?= $newCustomers > 0 ? '▲' : '' ?> +<?= $newCustomers ?> this month
                </span>
                <div class="ov-break">
                    <span class="ov-break-item">New (30 days): <strong><?= number_format($newCustomers) ?></strong></span>
                </div>
            </div>
        </div>
    </div>

</div><!-- /ov-grid -->

<!-- ═══════════════════════════════════════════════════════
     REVENUE CHART
═══════════════════════════════════════════════════════ -->
<div class="s-card">
    <div class="s-head">
        <div class="s-title">
            <svg viewBox="0 0 24 24"><path d="M3.5 18.5l6-6 4 4L22 6.92 20.59 5.5l-7.09 8-4-4L2 17l1.5 1.5z"/></svg>
            <?= e($chartTitle) ?>
        </div>
        <div class="s-meta">
            <span>Revenue: <strong>Birr <?= number_format($chartTotalRev, 0) ?></strong></span>
            <span>Orders: <strong><?= number_format($chartTotalOrd) ?></strong></span>
            <?php if ($chartTotalOrd > 0): ?>
            <span>Avg: <strong>Birr <?= number_format($chartTotalRev / $chartTotalOrd, 0) ?></strong></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Range tabs -->
    <div class="range-row">
        <?php foreach (['today'=>'Today','7d'=>'7 Days','30d'=>'30 Days','year'=>'12 Months'] as $k=>$lbl): ?>
        <a href="?range=<?= $k ?>" class="r-tab <?= $chartRange===$k?'active':'' ?>"><?= $lbl ?></a>
        <?php endforeach; ?>
    </div>

    <div class="chart-wrap">
        <?php if (empty($chartRows)): ?>
        <div class="chart-empty">
            <svg viewBox="0 0 24 24"><path d="M3.5 18.5l6-6 4 4L22 6.92 20.59 5.5l-7.09 8-4-4L2 17l1.5 1.5z"/></svg>
            <span>No completed orders in this period.</span>
            <span style="font-size:.75rem;">Orders must have status <strong>completed</strong> to appear here.</span>
        </div>
        <?php else: ?>
        <canvas id="revChart" role="img" aria-label="Revenue chart"></canvas>
        <?php endif; ?>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     BEST-SELLING ITEMS
═══════════════════════════════════════════════════════ -->
<div class="s-card">
    <div class="s-head">
        <div class="s-title">
            <svg viewBox="0 0 24 24" style="fill:#f59e0b;"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.62L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
            Best-Selling Items
        </div>
        <span class="card-badge">Top <?= count($bestItems) ?> by quantity</span>
    </div>

    <?php if (empty($bestItems)): ?>
    <div class="s-empty">
        <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
        No completed orders yet. Best-sellers appear once orders are marked <strong>completed</strong>.
    </div>
    <?php else: ?>
    <?php $rankCls = ['r1','r2','r3','r4','r5']; $rankLbl = ['1st','2nd','3rd','4th','5th']; ?>
    <?php foreach ($bestItems as $idx => $item):
        $pct    = $bestMaxQty > 0 ? round((int)$item['qty_sold'] / $bestMaxQty * 100, 1) : 0;
        $imgFile = $item['image'] ?? '';
        $hasImg  = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile);
    ?>
    <div class="bs-row">
        <div class="bs-rank <?= $rankCls[$idx] ?>"><?= $rankLbl[$idx] ?></div>
        <?php if ($hasImg): ?>
            <img class="bs-img" src="/uploads/menu/<?= e($imgFile) ?>"
                 alt="<?= e($item['item_name']) ?>" loading="lazy">
        <?php else: ?>
            <div class="bs-ph">
                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
            </div>
        <?php endif; ?>
        <div class="bs-info">
            <div class="bs-name"><?= e($item['item_name']) ?></div>
            <div class="bs-cat"><?= e($item['category_name']) ?></div>
            <div class="bs-track">
                <div class="bs-fill" style="width:<?= $pct ?>%"></div>
            </div>
        </div>
        <div class="bs-stats">
            <div class="bs-qty"><?= number_format((int)$item['qty_sold']) ?></div>
            <div class="bs-qlbl">units sold</div>
            <div class="bs-rev">Birr <?= number_format((float)$item['revenue'], 0) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════════════
     RECENT ORDERS  +  SALES BY CATEGORY
═══════════════════════════════════════════════════════ -->
<div class="two-col">

    <!-- Recent Orders -->
    <div class="s-card" style="margin-bottom:0;">
        <div class="s-head">
            <div class="s-title">
                <svg viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg>
                Recent Orders
            </div>
            <span class="card-badge">Latest 5</span>
        </div>
        <?php if (empty($recentOrders)): ?>
        <div class="s-empty">No orders placed yet.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="ro-tbl">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentOrders as $ord): ?>
                <tr>
                    <td>
                        <div class="ro-num"><?= e($ord['order_number']) ?></div>
                        <div class="ro-when"><?= date('M j, Y · g:i A', strtotime($ord['created_at'])) ?></div>
                        <div class="ro-type"><?= $ord['order_type'] === 'dine_in' ? '🪑 Dine-in' : '🥡 Takeaway' ?></div>
                    </td>
                    <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= e($ord['customer_name']) ?>
                    </td>
                    <td class="ro-amt">Birr <?= number_format((float)$ord['total_amount'], 0) ?></td>
                    <td><span class="badge badge-<?= e($ord['status']) ?>"><?= ucfirst(e($ord['status'])) ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Sales by Category -->
    <div class="s-card" style="margin-bottom:0;">
        <div class="s-head">
            <div class="s-title">
                <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                Sales by Category
            </div>
            <span class="card-badge"><?= count($catRows) ?> categor<?= count($catRows)!==1?'ies':'y' ?></span>
        </div>
        <?php if (empty($catRows)): ?>
        <div class="s-empty">No completed orders yet. Category breakdown appears once orders are completed.</div>
        <?php else: ?>
        <?php foreach ($catRows as $cat):
            $pct    = $catGrandTotal > 0 ? ($cat['revenue'] / $catGrandTotal) * 100 : 0;
            $barPct = $catMaxRev     > 0 ? ($cat['revenue'] / $catMaxRev)     * 100 : 0;
        ?>
        <div class="cat-row">
            <div class="cat-top">
                <span class="cat-name"><?= e($cat['category_name']) ?></span>
                <span class="cat-rev">Birr <?= number_format((float)$cat['revenue'], 0) ?></span>
            </div>
            <div class="cat-sub">
                <span><?= number_format((int)$cat['qty_sold']) ?> item<?= (int)$cat['qty_sold']!==1?'s':'' ?> sold</span>
                <span class="cat-pill"><?= number_format($pct,1) ?>% of revenue</span>
            </div>
            <div class="cat-track">
                <div class="cat-fill" style="width:<?= number_format($barPct,2) ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div><!-- /two-col -->

<!-- Bottom CTA -->
<div class="bottom-cta">
    <p>Need trend charts, order status breakdowns, and advanced analytics?</p>
    <a href="/admin/sales_dashboard.php" class="btn btn-primary">
        <svg viewBox="0 0 24 24" style="width:15px;height:15px;fill:currentColor;margin-right:.35rem;">
            <path d="M3.5 18.5l6-6 4 4L22 6.92 20.59 5.5l-7.09 8-4-4L2 17l1.5 1.5z"/>
        </svg>
        Open Full Sales Dashboard
    </a>
</div>

</main>
</div><!-- /main-content -->

<!-- Tooltip -->
<div id="cTip"></div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>

<?php if (!empty($chartRows)): ?>
<script>
(function(){
    'use strict';
    var canvas = document.getElementById('revChart');
    var tip    = document.getElementById('cTip');
    if (!canvas) return;

    var LABELS = <?= json_encode($chartLabels) ?>;
    var VALUES = <?= json_encode($chartRevenue) ?>;
    var ORDERS = <?= json_encode($chartOrders) ?>;
    var MAXVAL = <?= json_encode($chartMaxRev) ?>;

    function colors() {
        var d = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            grid: d ? '#30363d' : '#e2e8f0',
            text: d ? '#8b949e' : '#94a3b8',
            bg:   d ? '#161b22' : '#ffffff',
            fillA: d ? 'rgba(233,69,96,.30)' : 'rgba(233,69,96,.14)',
            fillB: d ? 'rgba(233,69,96,.02)' : 'rgba(233,69,96,.01)',
        };
    }

    var dpr = window.devicePixelRatio || 1;
    var PAD = {l:62, r:16, t:18, b:38};

    function niceTick(m) {
        if (!m) return 1000;
        var mag = Math.pow(10, Math.floor(Math.log10(m)));
        var n   = m / mag;
        return (n<=1?1:n<=2?2:n<=5?5:10) * mag;
    }

    function draw() {
        var W   = canvas.parentElement.clientWidth;
        var H   = 250;
        canvas.width  = W * dpr;
        canvas.height = H * dpr;
        canvas.style.width  = W + 'px';
        canvas.style.height = H + 'px';

        var ctx = canvas.getContext('2d');
        ctx.setTransform(dpr,0,0,dpr,0,0);
        ctx.clearRect(0,0,W,H);

        var C    = colors();
        var cW   = W - PAD.l - PAD.r;
        var cH   = H - PAD.t - PAD.b;
        var n    = VALUES.length;
        var aMax = niceTick(MAXVAL);

        // Grid lines + y-labels
        ctx.font = '10px Segoe UI,sans-serif';
        for (var i=0; i<=4; i++) {
            var y   = PAD.t + (cH/4)*i;
            var val = aMax * (1 - i/4);
            ctx.strokeStyle = C.grid; ctx.lineWidth = 1;
            ctx.beginPath(); ctx.moveTo(PAD.l,y); ctx.lineTo(PAD.l+cW,y); ctx.stroke();
            ctx.fillStyle = C.text; ctx.textAlign = 'right';
            ctx.fillText(val>=1000?(val/1000).toFixed(val%1000===0?0:1)+'k':val.toFixed(0), PAD.l-6, y+4);
        }

        // Points
        var pts = VALUES.map(function(v,i){
            return { x: PAD.l + (n===1 ? cW/2 : i*cW/(n-1)), y: PAD.t + cH*(1 - v/aMax) };
        });

        // Fill
        var gr = ctx.createLinearGradient(0,PAD.t,0,PAD.t+cH);
        gr.addColorStop(0,C.fillA); gr.addColorStop(1,C.fillB);
        ctx.beginPath();
        if (n===1) {
            ctx.rect(pts[0].x-3, pts[0].y, 6, PAD.t+cH-pts[0].y);
        } else {
            ctx.moveTo(pts[0].x, pts[0].y);
            for (var j=1; j<n; j++) {
                var cx=(pts[j-1].x+pts[j].x)/2, cy=(pts[j-1].y+pts[j].y)/2;
                ctx.quadraticCurveTo(pts[j-1].x,pts[j-1].y,cx,cy);
            }
            ctx.lineTo(pts[n-1].x,pts[n-1].y);
            ctx.lineTo(pts[n-1].x,PAD.t+cH); ctx.lineTo(pts[0].x,PAD.t+cH); ctx.closePath();
        }
        ctx.fillStyle = gr; ctx.fill();

        // Line
        ctx.beginPath(); ctx.strokeStyle='#e94560'; ctx.lineWidth=2.5; ctx.lineJoin='round';
        ctx.moveTo(pts[0].x,pts[0].y);
        for (var k=1; k<n; k++) {
            var cx2=(pts[k-1].x+pts[k].x)/2, cy2=(pts[k-1].y+pts[k].y)/2;
            ctx.quadraticCurveTo(pts[k-1].x,pts[k-1].y,cx2,cy2);
        }
        ctx.lineTo(pts[n-1].x,pts[n-1].y); ctx.stroke();

        // X labels (max 8)
        var step = Math.ceil(n/8);
        ctx.fillStyle=C.text; ctx.textAlign='center'; ctx.font='10px Segoe UI,sans-serif';
        for (var l=0; l<n; l+=step) ctx.fillText(String(LABELS[l]).substring(0,10), pts[l].x, H-8);
        if ((n-1)%step!==0) ctx.fillText(String(LABELS[n-1]).substring(0,10), pts[n-1].x, H-8);

        // Dots
        pts.forEach(function(p){
            ctx.beginPath(); ctx.arc(p.x,p.y,3.5,0,Math.PI*2);
            ctx.fillStyle='#e94560'; ctx.fill();
            ctx.strokeStyle=C.bg; ctx.lineWidth=1.5; ctx.stroke();
        });

        canvas._pts = pts;
    }

    // Tooltip on hover
    canvas.addEventListener('mousemove', function(e){
        if (!canvas._pts) return;
        var rect=canvas.getBoundingClientRect(), mx=e.clientX-rect.left;
        var ci=null, md=Infinity;
        canvas._pts.forEach(function(p,i){ var d=Math.abs(p.x-mx); if(d<md){md=d;ci=i;} });
        if (ci!==null && md<40) {
            tip.innerHTML = '<strong>'+LABELS[ci]+'</strong><br>'
                + 'Revenue: Birr '+Number(VALUES[ci]).toLocaleString('en',{minimumFractionDigits:0,maximumFractionDigits:0})+'<br>'
                + 'Orders: '+ORDERS[ci];
            tip.style.opacity='1';
            tip.style.left=(e.clientX+14)+'px';
            tip.style.top=(e.clientY-12)+'px';
        } else { tip.style.opacity='0'; }
    });
    canvas.addEventListener('mouseleave',function(){ tip.style.opacity='0'; });

    // Resize + theme change
    var t;
    window.addEventListener('resize',function(){ clearTimeout(t); t=setTimeout(draw,80); });
    new MutationObserver(draw).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});

    draw();
})();
</script>
<?php endif; ?>

</body>
</html>
