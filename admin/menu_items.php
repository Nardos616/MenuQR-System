<?php

// ============================================================
// MenuQR - Menu Items: List
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Read filter params from URL --------------------------
$filterCat  = isset($_GET['cat'])    ? (int) $_GET['cat']           : 0;
$filterAvail= isset($_GET['avail'])  ? (int) $_GET['avail']         : -1; // -1 = all
$search     = isset($_GET['search']) ? trim($_GET['search'])        : '';

// --- Build query with optional filters --------------------
$sql    = "SELECT m.*, c.category_name
           FROM menu_items m
           JOIN categories c ON c.id = m.category_id
           WHERE 1=1";
$params = [];

if ($filterCat > 0) {
    $sql .= " AND m.category_id = ?";
    $params[] = $filterCat;
}
if ($filterAvail === 0 || $filterAvail === 1) {
    $sql .= " AND m.availability = ?";
    $params[] = $filterAvail;
}
if ($search !== '') {
    $sql .= " AND m.food_name LIKE ?";
    $params[] = '%' . $search . '%';
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// --- All categories for the filter dropdown ---------------
$catStmt    = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name");
$categories = $catStmt->fetchAll();

// --- Flash messages from other pages ----------------------
$flashMsg  = '';
$flashType = 'flash-success';

if (!empty($_GET['msg'])) {
    $flashMsg = match($_GET['msg']) {
        'added'   => 'Menu item added successfully.',
        'edited'  => 'Menu item updated successfully.',
        'deleted' => 'Menu item deleted successfully.',
        'toggled' => 'Availability updated.',
        default   => ''
    };
}
if (!empty($_GET['error'])) {
    $flashType = 'flash-error';
    $flashMsg  = match($_GET['error']) {
        'not_found'   => 'Menu item not found.',
        'delete_fail' => 'Could not delete the item. Please try again.',
        default       => 'An error occurred.'
    };
}

$csrfToken   = csrfToken();
$activePage  = 'menu_items';
$topbarTitle = 'Menu Items';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Items – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <!-- Page toolbar -->
        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Menu Items</h1>
                <p>Manage every dish and drink on your menu.</p>
            </div>
            <a href="/admin/add_menu_item.php" class="btn btn-primary">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Add New Item
            </a>
        </div>

        <!-- Flash -->
        <?php if ($flashMsg): ?>
            <div class="flash <?= $flashType ?>">
                <svg viewBox="0 0 24 24">
                    <?php if ($flashType === 'flash-success'): ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    <?php else: ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    <?php endif; ?>
                </svg>
                <?= e($flashMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Filter bar -->
        <form method="GET" action="/admin/menu_items.php" class="filter-bar">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by name…" style="min-width:180px;">

            <select name="cat">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $filterCat === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="avail">
                <option value="-1" <?= $filterAvail === -1 ? 'selected' : '' ?>>All Statuses</option>
                <option value="1"  <?= $filterAvail ===  1 ? 'selected' : '' ?>>Available</option>
                <option value="0"  <?= $filterAvail ===  0 ? 'selected' : '' ?>>Unavailable</option>
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>
            <?php if ($filterCat > 0 || $filterAvail !== -1 || $search !== ''): ?>
                <a href="/admin/menu_items.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>

        <!-- Results count -->
        <p style="font-size:.82rem; color:var(--text-muted); margin-bottom:1rem;">
            Showing <?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?>
        </p>

        <!-- Card grid or empty state -->
        <?php if (empty($items)): ?>
            <div class="content-card">
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.09 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/></svg>
                    <h3><?= ($filterCat > 0 || $filterAvail !== -1 || $search !== '') ? 'No items match your filters.' : 'No menu items yet.' ?></h3>
                    <p>
                        <?php if ($filterCat > 0 || $filterAvail !== -1 || $search !== ''): ?>
                            Try adjusting or clearing your filters.
                        <?php else: ?>
                            Click "Add New Item" to add your first dish or drink.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                <div class="item-card">

                    <!-- Image -->
                    <?php if ($item['image'] && file_exists(__DIR__ . '/../uploads/menu/' . $item['image'])): ?>
                        <img class="item-card-img"
                             src="/uploads/menu/<?= e($item['image']) ?>"
                             alt="<?= e($item['food_name']) ?>">
                    <?php else: ?>
                        <div class="item-card-img-placeholder">
                            <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                        </div>
                    <?php endif; ?>

                    <!-- Body -->
                    <div class="item-card-body">
                        <div class="item-card-category"><?= e($item['category_name']) ?></div>
                        <div class="item-card-name"><?= e($item['food_name']) ?></div>
                        <?php if ($item['description']): ?>
                            <div class="item-card-desc"><?= e($item['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Footer: price + availability + actions -->
                    <div class="item-card-footer">
                        <div>
                            <div class="item-price">Birr <?= number_format((float) $item['price'], 2) ?></div>
                            <?php if ($item['availability']): ?>
                                <span class="badge badge-available" style="margin-top:.3rem;">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg>
                                    Available
                                </span>
                            <?php else: ?>
                                <span class="badge badge-unavailable" style="margin-top:.3rem;">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg>
                                    Unavailable
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="item-card-actions">
                            <!-- Toggle availability -->
                            <form class="toggle-form" method="POST" action="/admin/toggle_availability.php">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="current" value="<?= (int) $item['availability'] ?>">
                                <button type="submit"
                                        class="btn btn-sm <?= $item['availability'] ? 'btn-toggle-on' : 'btn-toggle-off' ?>"
                                        title="<?= $item['availability'] ? 'Mark unavailable' : 'Mark available' ?>">
                                    <?= $item['availability'] ? '✓' : '✗' ?>
                                </button>
                            </form>
                            <!-- Edit -->
                            <a href="/admin/edit_menu_item.php?id=<?= (int) $item['id'] ?>"
                               class="btn btn-warning btn-sm">
                                <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                            </a>
                            <!-- Delete -->
                            <button type="button"
                                    class="btn btn-danger btn-sm"
                                    onclick="confirmDelete(<?= (int) $item['id'] ?>, '<?= e(addslashes($item['food_name'])) ?>')">
                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </div>
                    </div>

                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

<!-- Delete confirmation modal -->
<div class="modal-backdrop" id="deleteModal">
    <div class="modal">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
        </div>
        <h3>Delete Menu Item?</h3>
        <p id="deleteMsg">This action cannot be undone.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
            <form id="deleteForm" method="POST" action="/admin/delete_menu_item.php" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" id="deleteId">
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
<script>
function confirmDelete(id, name) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteMsg').innerHTML = 'Are you sure you want to delete <strong>"' + name + '"</strong>? This cannot be undone.';
    document.getElementById('deleteModal').classList.add('active');
}
function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
}
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
</body>
</html>
