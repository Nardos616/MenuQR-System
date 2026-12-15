<?php
// ============================================================
// MenuQR - Admin: All Customer Reviews
// Admin can view all reviews, hide/unhide, or delete them.
// Customer identities are shown only to the admin.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Handle actions (hide / unhide / delete) ---------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action   = $_POST['action']    ?? '';
    $reviewId = (int)($_POST['review_id'] ?? 0);

    if ($reviewId > 0) {
        match ($action) {
            'hide'   => $pdo->prepare("UPDATE reviews SET is_hidden = 1 WHERE id = ?")->execute([$reviewId]),
            'unhide' => $pdo->prepare("UPDATE reviews SET is_hidden = 0 WHERE id = ?")->execute([$reviewId]),
            'delete' => $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$reviewId]),
            default  => null,
        };
    }

    header('Location: /admin/reviews.php?done=1');
    exit;
}

// --- Filters -----------------------------------------------
$filterStatus = $_GET['status'] ?? 'all';   // all | visible | hidden
$filterItem   = (int)($_GET['item'] ?? 0);

$sql    = "SELECT r.id, r.rating, r.comment, r.is_hidden, r.created_at, r.updated_at,
                  u.full_name AS customer_name, u.email AS customer_email,
                  m.id AS item_id, m.food_name
           FROM reviews r
           JOIN users      u ON u.id = r.user_id
           JOIN menu_items m ON m.id = r.menu_item_id
           WHERE 1=1";
$params = [];

if ($filterStatus === 'visible') { $sql .= " AND r.is_hidden = 0"; }
if ($filterStatus === 'hidden')  { $sql .= " AND r.is_hidden = 1"; }
if ($filterItem > 0)             { $sql .= " AND r.menu_item_id = ?"; $params[] = $filterItem; }

$sql .= " ORDER BY r.updated_at DESC";

$stmt    = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

// All items for filter dropdown
$items = $pdo->query("SELECT id, food_name FROM menu_items ORDER BY food_name")->fetchAll();

// Summary stats
$statsStmt = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(is_hidden = 0) AS visible,
            SUM(is_hidden = 1) AS hidden,
            ROUND(AVG(CASE WHEN is_hidden = 0 THEN rating END), 1) AS avg_rating
     FROM reviews"
);
$stats = $statsStmt->fetch();

$csrfToken   = csrfToken();
$activePage  = 'reviews';
$topbarTitle = 'Customer Reviews';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Customer Reviews</h1>
                <p>All reviews from all customers. Hide or delete inappropriate ones.</p>
            </div>
        </div>

        <?php if (isset($_GET['done'])): ?>
            <div class="flash flash-success" style="max-width:900px;">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                Action completed.
            </div>
        <?php endif; ?>

        <!-- Summary stats -->
        <div class="stats-grid" style="margin-bottom:1.5rem;grid-template-columns:repeat(4,1fr);">
            <div class="stat-card card-blue">
                <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg></div>
                <div class="stat-info">
                    <div class="stat-label">Total Reviews</div>
                    <div class="stat-value"><?= (int)$stats['total'] ?></div>
                </div>
            </div>
            <div class="stat-card card-green">
                <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg></div>
                <div class="stat-info">
                    <div class="stat-label">Visible</div>
                    <div class="stat-value"><?= (int)$stats['visible'] ?></div>
                </div>
            </div>
            <div class="stat-card card-red">
                <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg></div>
                <div class="stat-info">
                    <div class="stat-label">Hidden</div>
                    <div class="stat-value"><?= (int)$stats['hidden'] ?></div>
                </div>
            </div>
            <div class="stat-card card-purple">
                <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg></div>
                <div class="stat-info">
                    <div class="stat-label">Avg Rating</div>
                    <div class="stat-value"><?= $stats['avg_rating'] ?? '—' ?></div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="/admin/reviews.php" class="filter-bar" style="margin-bottom:1.25rem;">
            <select name="status">
                <option value="all"     <?= $filterStatus === 'all'     ? 'selected' : '' ?>>All Status</option>
                <option value="visible" <?= $filterStatus === 'visible' ? 'selected' : '' ?>>Visible Only</option>
                <option value="hidden"  <?= $filterStatus === 'hidden'  ? 'selected' : '' ?>>Hidden Only</option>
            </select>
            <select name="item">
                <option value="0">All Items</option>
                <?php foreach ($items as $it): ?>
                    <option value="<?= (int)$it['id'] ?>" <?= $filterItem === (int)$it['id'] ? 'selected' : '' ?>>
                        <?= e($it['food_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filter</button>
            <?php if ($filterStatus !== 'all' || $filterItem > 0): ?>
                <a href="/admin/reviews.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>

        <!-- Reviews table -->
        <div class="content-card">
            <div class="content-card-header">
                <h2>
                    <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                    Reviews
                </h2>
                <span class="card-badge"><?= count($reviews) ?> shown</span>
            </div>

            <?php if (empty($reviews)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                    <h3>No reviews found</h3>
                    <p>Try adjusting your filters.</p>
                </div>
            <?php else: ?>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Item</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:.85rem;"><?= e($rev['customer_name']) ?></div>
                                <div style="font-size:.75rem;color:var(--text-muted);"><?= e($rev['customer_email']) ?></div>
                            </td>
                            <td style="font-size:.85rem;font-weight:600;"><?= e($rev['food_name']) ?></td>
                            <td>
                                <span style="color:#f59e0b;font-size:1rem;letter-spacing:1px;">
                                    <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                </span>
                            </td>
                            <td style="font-size:.82rem;color:var(--text-secondary);max-width:260px;">
                                <?php if ($rev['comment']): ?>
                                    <?= e(mb_substr($rev['comment'], 0, 120)) ?><?= mb_strlen($rev['comment']) > 120 ? '…' : '' ?>
                                <?php else: ?>
                                    <em style="color:var(--text-muted);">No comment</em>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">
                                <?= date('M j, Y', strtotime($rev['updated_at'])) ?>
                            </td>
                            <td>
                                <?php if ($rev['is_hidden']): ?>
                                    <span class="badge badge-unavailable">Hidden</span>
                                <?php else: ?>
                                    <span class="badge badge-available">Visible</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-group">
                                    <!-- Toggle visibility -->
                                    <form method="POST" action="/admin/reviews.php" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="review_id"  value="<?= (int)$rev['id'] ?>">
                                        <input type="hidden" name="action"     value="<?= $rev['is_hidden'] ? 'unhide' : 'hide' ?>">
                                        <button type="submit" class="btn btn-warning btn-sm">
                                            <?= $rev['is_hidden'] ? '👁 Show' : '🚫 Hide' ?>
                                        </button>
                                    </form>
                                    <!-- Delete -->
                                    <form method="POST" action="/admin/reviews.php" style="display:inline;"
                                          onsubmit="return confirm('Delete this review permanently?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="review_id"  value="<?= (int)$rev['id'] ?>">
                                        <input type="hidden" name="action"     value="delete">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
