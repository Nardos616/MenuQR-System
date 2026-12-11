<?php

// ============================================================
// MenuQR - Category Management (List + Add)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Handle Add Category form submission -------------------
$errors  = [];
$success = '';
$formName = '';
$formDesc = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {

    verifyCsrf();

    $formName = trim($_POST['category_name'] ?? '');
    $formDesc = trim($_POST['description']   ?? '');

    // Validate name
    if ($formName === '') {
        $errors['category_name'] = 'Category name is required.';
    } elseif (strlen($formName) > 100) {
        $errors['category_name'] = 'Category name must be 100 characters or fewer.';
    }

    // Check for duplicate name (case-insensitive)
    if (empty($errors['category_name'])) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE LOWER(category_name) = LOWER(?) LIMIT 1");
        $stmt->execute([$formName]);
        if ($stmt->fetch()) {
            $errors['category_name'] = 'A category with this name already exists.';
        }
    }

    // Insert if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->execute([$formName, $formDesc ?: null]);

        $success  = 'Category "' . htmlspecialchars($formName, ENT_QUOTES, 'UTF-8') . '" was added successfully.';
        $formName = '';
        $formDesc = '';
    }
}

// --- Fetch all categories with item counts ----------------
$stmt = $pdo->query(
    "SELECT c.id, c.category_name, c.description, c.created_at,
            COUNT(m.id) AS item_count
     FROM categories c
     LEFT JOIN menu_items m ON m.category_id = c.id
     GROUP BY c.id
     ORDER BY c.created_at DESC"
);
$categories = $stmt->fetchAll();
$totalCategories = count($categories);

// --- Flash message passed via URL after edit/delete -------
$flashMsg  = '';
$flashType = 'flash-success';

if (!empty($_GET['msg'])) {
    $flashMsg = match($_GET['msg']) {
        'edited'  => 'Category updated successfully.',
        'deleted' => 'Category deleted successfully.',
        default   => ''
    };
}
if (!empty($_GET['error'])) {
    $flashType = 'flash-error';
    $flashMsg  = match($_GET['error']) {
        'has_items'      => 'Cannot delete this category because it still contains menu items.',
        'not_found'      => 'Category not found.',
        'no_categories'  => 'Please create at least one category before adding menu items.',
        default          => 'An error occurred.'
    };
}

$csrfToken  = csrfToken();
$activePage = 'categories';
$topbarTitle = 'Categories';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories – MenuQR Admin</title>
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
                <h1>Categories</h1>
                <p>Organise your menu into sections that customers can browse.</p>
            </div>
        </div>

        <!-- Flash messages from redirects -->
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

        <!-- Add Category success message -->
        <?php if ($success): ?>
            <div class="flash flash-success">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <div class="cat-layout-grid">

            <!-- ── Categories table ──────────────────────── -->
            <div class="content-card">
                <div class="content-card-header">
                    <h2>
                        <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                        All Categories
                    </h2>
                    <span class="card-badge"><?= $totalCategories ?> total</span>
                </div>

                <?php if (empty($categories)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/></svg>
                        <h3>No categories yet</h3>
                        <p>Use the form on the right to add your first category.</p>
                    </div>
                <?php else: ?>
                    <div class="data-table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Category</th>
                                    <th>Items</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $i => $cat): ?>
                                <tr>
                                    <td style="color:var(--text-muted); font-size:.8rem;"><?= $i + 1 ?></td>
                                    <td>
                                        <div class="cat-name"><?= e($cat['category_name']) ?></div>
                                        <?php if ($cat['description']): ?>
                                            <div class="cat-desc"><?= e($cat['description']) ?></div>
                                        <?php else: ?>
                                            <div class="cat-desc" style="font-style:italic;">No description</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="count-badge"><?= (int) $cat['item_count'] ?></span>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <a href="/admin/edit_category.php?id=<?= (int) $cat['id'] ?>"
                                               class="btn btn-warning btn-sm">
                                                <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                                Edit
                                            </a>
                                            <!-- Delete triggers the confirmation modal -->
                                            <button type="button"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="confirmDelete(<?= (int) $cat['id'] ?>, '<?= e(addslashes($cat['category_name'])) ?>', <?= (int) $cat['item_count'] ?>)">
                                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── Add Category form ─────────────────────── -->
            <div class="form-card">
                <div class="form-card-header">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    <h2>Add New Category</h2>
                </div>
                <div class="form-card-body">
                    <form method="POST" action="/admin/categories.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action"     value="add">

                        <div class="field">
                            <label for="category_name">Category Name <span style="color:var(--brand-accent)">*</span></label>
                            <input type="text"
                                   id="category_name"
                                   name="category_name"
                                   value="<?= e($formName) ?>"
                                   placeholder="e.g. Starters, Mains, Drinks"
                                   maxlength="100"
                                   class="<?= isset($errors['category_name']) ? 'input-error' : '' ?>">
                            <?php if (isset($errors['category_name'])): ?>
                                <span class="field-error"><?= e($errors['category_name']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="description">Description <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
                            <textarea id="description"
                                      name="description"
                                      rows="3"
                                      placeholder="A short description of this category"><?= e($formDesc) ?></textarea>
                            <span class="field-hint">Visible to customers on the menu page.</span>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                                Add Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div><!-- /grid -->

    </main>
</div>

<!-- ── Delete confirmation modal ──────────────────────────── -->
<div class="modal-backdrop" id="deleteModal">
    <div class="modal">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
        </div>
        <h3>Delete Category?</h3>
        <p id="deleteModalMsg">Are you sure you want to delete this category?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <form id="deleteForm" method="POST" action="/admin/delete_category.php" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" id="deleteId">
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>

<script>
function confirmDelete(id, name, itemCount) {
    document.getElementById('deleteId').value = id;

    const msg = itemCount > 0
        ? `<strong>"${name}"</strong> cannot be deleted because it contains <strong>${itemCount} menu item(s)</strong>. Remove the items first.`
        : `Are you sure you want to delete <strong>"${name}"</strong>? This action cannot be undone.`;

    document.getElementById('deleteModalMsg').innerHTML = msg;

    // If the category has items, hide the confirm button
    const submitBtn = document.querySelector('#deleteForm button[type="submit"]');
    submitBtn.style.display = itemCount > 0 ? 'none' : '';

    document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Close modal when clicking the backdrop
document.getElementById('deleteModal').addEventListener('click', function (e) {
    if (e.target === this) closeDeleteModal();
});
</script>

</body>
</html>
