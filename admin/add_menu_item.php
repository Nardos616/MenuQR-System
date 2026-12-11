<?php

// ============================================================
// MenuQR - Add Menu Item
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/upload.php';

requireLogin();

// Redirect if no categories exist yet
$catCheck = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
if ((int) $catCheck === 0) {
    header('Location: /admin/categories.php?error=no_categories');
    exit;
}

// Load all categories for the dropdown
$catStmt    = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name");
$categories = $catStmt->fetchAll();

$errors = [];

// Carry form values back on validation failure
$formData = [
    'food_name'    => '',
    'description'  => '',
    'price'        => '',
    'category_id'  => '',
    'availability' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    // Collect inputs
    $formData['food_name']    = trim($_POST['food_name']    ?? '');
    $formData['description']  = trim($_POST['description']  ?? '');
    $formData['price']        = trim($_POST['price']        ?? '');
    $formData['category_id']  = trim($_POST['category_id']  ?? '');
    $formData['availability'] = isset($_POST['availability']) ? '1' : '0';

    // --- Validation ---

    if ($formData['food_name'] === '') {
        $errors['food_name'] = 'Food name is required.';
    } elseif (strlen($formData['food_name']) > 150) {
        $errors['food_name'] = 'Food name must be 150 characters or fewer.';
    }

    if ($formData['price'] === '') {
        $errors['price'] = 'Price is required.';
    } elseif (!is_numeric($formData['price']) || (float) $formData['price'] < 0) {
        $errors['price'] = 'Price must be a positive number.';
    }

    if ($formData['category_id'] === '') {
        $errors['category_id'] = 'Please select a category.';
    } else {
        // Confirm the category actually exists
        $chk = $pdo->prepare("SELECT id FROM categories WHERE id = ? LIMIT 1");
        $chk->execute([$formData['category_id']]);
        if (!$chk->fetch()) {
            $errors['category_id'] = 'Invalid category selected.';
        }
    }

    // Handle optional image upload
    $imageFilename = null;
    if (!empty($_FILES['image']['name'])) {
        $upload = handleImageUpload($_FILES['image']);
        if ($upload['error']) {
            $errors['image'] = $upload['error'];
        } else {
            $imageFilename = $upload['filename'];
        }
    }

    // Insert if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO menu_items (category_id, food_name, description, price, image, availability)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int)   $formData['category_id'],
                    $formData['food_name'],
                    $formData['description'] ?: null,
            (float) $formData['price'],
                    $imageFilename,
            (int)   $formData['availability'],
        ]);

        header('Location: /admin/menu_items.php?msg=added');
        exit;
    }
}

$csrfToken   = csrfToken();
$activePage  = 'menu_items';
$topbarTitle = 'Add Menu Item';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Menu Item – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Add Menu Item</h1>
                <p>Fill in the details below to add a new dish or drink.</p>
            </div>
            <a href="/admin/menu_items.php" class="btn btn-secondary">
                <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                Back to Menu Items
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="flash flash-error">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                Please fix the errors below.
            </div>
        <?php endif; ?>

        <div style="max-width:620px;">
        <div class="form-card">
            <div class="form-card-header">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                <h2>New Item Details</h2>
            </div>
            <div class="form-card-body">

                <form method="POST" action="/admin/add_menu_item.php"
                      enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Food name -->
                    <div class="field">
                        <label for="food_name">Food Name <span style="color:var(--brand-accent)">*</span></label>
                        <input type="text" id="food_name" name="food_name"
                               value="<?= e($formData['food_name']) ?>"
                               placeholder="e.g. Grilled Chicken Burger"
                               maxlength="150"
                               class="<?= isset($errors['food_name']) ? 'input-error' : '' ?>">
                        <?php if (isset($errors['food_name'])): ?>
                            <span class="field-error"><?= e($errors['food_name']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Category -->
                    <div class="field">
                        <label for="category_id">Category <span style="color:var(--brand-accent)">*</span></label>
                        <select id="category_id" name="category_id"
                                style="width:100%; padding:.65rem .9rem; border:1.5px solid var(--border); border-radius:8px; font-size:.9rem; font-family:inherit; background:#f9fafb; outline:none;"
                                class="<?= isset($errors['category_id']) ? 'input-error' : '' ?>">
                            <option value="">— Select a category —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"
                                    <?= $formData['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category_id'])): ?>
                            <span class="field-error"><?= e($errors['category_id']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Price -->
                    <div class="field">
                        <label for="price">Price <span style="color:var(--brand-accent)">*</span></label>
                        <div class="input-prefix-wrap">
                            <span class="input-prefix">$</span>
                            <input type="number" id="price" name="price"
                                   value="<?= e($formData['price']) ?>"
                                   placeholder="0.00"
                                   step="0.01" min="0"
                                   class="<?= isset($errors['price']) ? 'input-error' : '' ?>">
                        </div>
                        <?php if (isset($errors['price'])): ?>
                            <span class="field-error"><?= e($errors['price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="field">
                        <label for="description">Description <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
                        <textarea id="description" name="description" rows="3"
                                  placeholder="A short description shown to customers"><?= e($formData['description']) ?></textarea>
                    </div>

                    <!-- Image upload -->
                    <div class="field">
                        <label>Food Image <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
                        <div class="upload-area" id="uploadArea">
                            <input type="file" name="image" id="imageInput"
                                   accept="image/jpeg,image/png,image/gif,image/webp"
                                   onchange="previewImage(this)">
                            <div class="upload-area-icon">
                                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                            </div>
                            <div class="upload-area-text">
                                <strong>Click to upload</strong> or drag and drop<br>
                                JPG, PNG, GIF, WebP — max 2 MB
                            </div>
                            <div class="upload-preview" id="uploadPreview">
                                <img id="previewImg" src="" alt="Preview">
                            </div>
                        </div>
                        <?php if (isset($errors['image'])): ?>
                            <span class="field-error"><?= e($errors['image']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Availability -->
                    <div class="field" style="display:flex; align-items:center; gap:.75rem;">
                        <input type="checkbox" id="availability" name="availability"
                               <?= $formData['availability'] === '1' ? 'checked' : '' ?>
                               style="width:18px; height:18px; cursor:pointer; accent-color:var(--brand-accent);">
                        <label for="availability" style="margin:0; cursor:pointer;">
                            Mark as <strong>Available</strong> (visible on the customer menu)
                        </label>
                    </div>

                    <div class="form-actions" style="margin-top:1.25rem;">
                        <button type="submit" class="btn btn-primary">
                            <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                            Add Menu Item
                        </button>
                        <a href="/admin/menu_items.php" class="btn btn-secondary">Cancel</a>
                    </div>

                </form>
            </div>
        </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
<script>
function previewImage(input) {
    const preview = document.getElementById('uploadPreview');
    const img     = document.getElementById('previewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
