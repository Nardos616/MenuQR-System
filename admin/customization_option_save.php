<?php
// ============================================================
// MenuQR - Admin: Customization Option Save Handler (POST only)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/customization_groups.php');
    exit;
}

verifyCsrf();

$groupId   = (int)($_POST['group_id']  ?? 0);
$optionId  = (int)($_POST['option_id'] ?? 0);
$name      = trim($_POST['name']        ?? '');
$price     = trim($_POST['extra_price'] ?? '0');
$isDefault = isset($_POST['is_default']) ? 1 : 0;
$isActive  = isset($_POST['is_active'])  ? 1 : 0;
$sort      = max(0, (int)($_POST['sort_order'] ?? 0));

// Validate group exists
if ($groupId <= 0) {
    header('Location: /admin/customization_groups.php?error=group_req');
    exit;
}
$gs = $pdo->prepare("SELECT id FROM customization_groups WHERE id = ?");
$gs->execute([$groupId]);
if (!$gs->fetch()) {
    header('Location: /admin/customization_groups.php?error=group_req');
    exit;
}

// Validate name
if ($name === '') {
    header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&error=option_name');
    exit;
}

// Validate price
if (!is_numeric($price) || (float)$price < 0) {
    header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&error=option_price');
    exit;
}
$price = number_format((float)$price, 2, '.', '');

if ($optionId > 0) {
    // Update existing option (verify it belongs to this group)
    $stmt = $pdo->prepare(
        "UPDATE customization_options
         SET name=?, extra_price=?, is_default=?, is_active=?, sort_order=?
         WHERE id=? AND group_id=?"
    );
    $stmt->execute([$name, $price, $isDefault, $isActive, $sort, $optionId, $groupId]);
} else {
    // Insert new option
    $stmt = $pdo->prepare(
        "INSERT INTO customization_options (group_id, name, extra_price, is_default, is_active, sort_order)
         VALUES (?,?,?,?,?,?)"
    );
    $stmt->execute([$groupId, $name, $price, $isDefault, $isActive, $sort]);
}

header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&msg=option_saved');
exit;
