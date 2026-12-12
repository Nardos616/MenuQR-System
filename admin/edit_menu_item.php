<?php

// ============================================================
// MenuQR - Edit Menu Item
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/upload.php';

requireLogin();

// Load item by ID
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: /admin/menu_items.php?error=not_found');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: /admin/menu_items.php?error=not_found');
    exit;
}

// Load all categories for the dropdown
$catStmt    = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name");
$categories = $catStmt->fetchAll();

$errors = [];

// Pre-fill form with existing data
$formData = [
    'food_name'    => $item['food_name'],
    'description'  => $item['description'] ?? '',
    'price'        => $item['price'],
    'category_id'  => $item['category_id'],
    'availability' => $item['availability'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $formData['food_name']    = trim($_POST['food_name']    ?? '');
    $formData['description']  = trim($_POST['description']  ?? '');
    $formData['price']        = trim($_POST['price']        ?? '');
    $formData['category_id']  = trim($_POST['category_id']  ?? '');
    $formData['availability'] = isset($_POST['availability']) ? 1 : 0;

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
        $chk = $pdo->prepare("SELECT id FROM categories WHERE id = ? LIMIT 1");
        $chk->execute([$formData['category_id']]);
        if (!$chk->fetch()) {
            $errors['category_id'] = 'Invalid category selected.';
        }
    }

    // Handle optional new image (keep existing if no new file chosen)
    $imageFilename = $item['image']; // default: keep existing
    if (!empty($_FILES['image']['name'])) {
        $upload = handleImageUpload($_FILES['image'], $item['image']);
        if ($upload['error']) {
            $errors['image'] = $upload['error'];
        } else {
            $imageFilename = $upload['filename'];
        }
    }

    // Update if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE menu_items
             SET category_id = ?, food_name = ?, description = ?,
                 price = ?, image = ?, availability = ?
             WHERE id = ?"
        );
        $stmt->execute([
            (int)   $formData['category_id'],
                    $formData['food_name'],
                    $formData['description'] ?: null,
            (float) $formData['price'],
                    $imageFilename,
            (int)   $formData['availability'],
            $id,
        ]);

        header('Location: /admin/menu_items.php?msg=edited');
        exit;
    }
}

$csrfToken   = csrfToken();
$activePage  = 'menu_items';
$topbarTitle = 'Edit Menu Item';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu Item – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Edit Menu Item</h1>
                <p>Update the details for <strong><?= e($item['food_name']) ?></strong>.</p>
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
                <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                <h2>Editing: <?= e($item['food_name']) ?></h2>
            </div>
            <div class="form-card-body">

                <form method="POST" action="/admin/edit_menu_item.php?id=<?= $id ?>"
                      enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Food name -->
                    <div class="field">
                        <label for="food_name">Food Name <span style="color:var(--brand-accent)">*</span></label>
                        <input type="text" id="food_name" name="food_name"
                               value="<?= e($formData['food_name']) ?>"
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
                            <span class="input-prefix">Birr</span>
                            <input type="number" id="price" name="price"
                                   value="<?= e($formData['price']) ?>"
                                   step="1" min="0"
                                   class="<?= isset($errors['price']) ? 'input-error' : '' ?>">
                        </div>
                        <?php if (isset($errors['price'])): ?>
                            <span class="field-error"><?= e($errors['price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="field">
                        <label for="description">Description <span style="color:var(--text-muted); font-weight:400;">(optional)</span></label>
                        <textarea id="description" name="description" rows="3"><?= e($formData['description']) ?></textarea>
                    </div>

                    <!-- Image -->
                    <div class="field">
                        <label>Food Image</label>

                        <?php if ($item['image'] && file_exists(__DIR__ . '/../uploads/menu/' . $item['image'])): ?>
                            <div class="current-image-wrap">
                                <span class="current-image-label">Current image:</span>
                                <img src="/uploads/menu/<?= e($item['image']) ?>" alt="Current">
                            </div>
                        <?php endif; ?>

                        <div class="upload-area">
                            <input type="file" name="image" id="imageInput"
                                   accept="image/jpeg,image/png,image/gif,image/webp"
                                   onchange="previewImage(this)">
                            <div class="upload-area-icon">
                                <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                            </div>
                            <div class="upload-area-text">
                                <strong>Click to replace</strong> — leave blank to keep current<br>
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
                               <?= $formData['availability'] ? 'checked' : '' ?>
                               style="width:18px; height:18px; cursor:pointer; accent-color:var(--brand-accent);">
                        <label for="availability" style="margin:0; cursor:pointer;">
                            Mark as <strong>Available</strong>
                        </label>
                    </div>

                    <div class="form-actions" style="margin-top:1.25rem;">
                        <button type="submit" class="btn btn-primary">
                            <svg viewBox="0 0 24 24"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
                            Save Changes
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
