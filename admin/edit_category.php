<?php

// ============================================================
// MenuQR - Edit Category
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --- Load the category by ID from the URL -----------------
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: /admin/categories.php?error=not_found');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: /admin/categories.php?error=not_found');
    exit;
}

// --- Handle form submission --------------------------------
$errors   = [];
$formName = $category['category_name'];
$formDesc = $category['description'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $formName = trim($_POST['category_name'] ?? '');
    $formDesc = trim($_POST['description']   ?? '');

    // Validate name
    if ($formName === '') {
        $errors['category_name'] = 'Category name is required.';
    } elseif (strlen($formName) > 100) {
        $errors['category_name'] = 'Category name must be 100 characters or fewer.';
    }

    // Check for duplicate name — ignore the current row itself
    if (empty($errors['category_name'])) {
        $stmt = $pdo->prepare(
            "SELECT id FROM categories WHERE LOWER(category_name) = LOWER(?) AND id != ? LIMIT 1"
        );
        $stmt->execute([$formName, $id]);
        if ($stmt->fetch()) {
            $errors['category_name'] = 'Another category with this name already exists.';
        }
    }

    // Update if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE categories SET category_name = ?, description = ? WHERE id = ?"
        );
        $stmt->execute([$formName, $formDesc ?: null, $id]);

        header('Location: /admin/categories.php?msg=edited');
        exit;
    }
}

$csrfToken   = csrfToken();
$activePage  = 'categories';
$topbarTitle = 'Edit Category';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Category – MenuQR Admin</title>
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
                <h1>Edit Category</h1>
                <p>Update the name or description of this category.</p>
            </div>
            <a href="/admin/categories.php" class="btn btn-secondary">
                <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                Back to Categories
            </a>
        </div>

        <!-- Edit form -->
        <div style="max-width: 540px;">
            <div class="form-card">
                <div class="form-card-header">
                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                    <h2>Editing: <?= e($category['category_name']) ?></h2>
                </div>
                <div class="form-card-body">

                    <?php if (!empty($errors)): ?>
                        <div class="flash flash-error" style="margin-bottom:1.1rem;">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            Please fix the errors below.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/admin/edit_category.php?id=<?= $id ?>" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                        <div class="field">
                            <label for="category_name">Category Name <span style="color:var(--brand-accent)">*</span></label>
                            <input type="text"
                                   id="category_name"
                                   name="category_name"
                                   value="<?= e($formName) ?>"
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
                                      rows="4"><?= e($formDesc) ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg viewBox="0 0 24 24"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
                                Save Changes
                            </button>
                            <a href="/admin/categories.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
