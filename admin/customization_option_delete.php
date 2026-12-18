<?php
// ============================================================
// MenuQR - Admin: Delete Customization Option (POST only)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/customization_groups.php');
    exit;
}

verifyCsrf();

$optionId = (int)($_POST['option_id'] ?? 0);
$groupId  = (int)($_POST['group_id']  ?? 0);

if ($optionId > 0 && $groupId > 0) {
    // Only delete if the option belongs to the specified group
    $stmt = $pdo->prepare("DELETE FROM customization_options WHERE id = ? AND group_id = ?");
    $stmt->execute([$optionId, $groupId]);
}

header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&msg=option_deleted');
exit;
