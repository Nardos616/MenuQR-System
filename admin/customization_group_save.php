<?php
// ============================================================
// MenuQR - Admin: Customization Group Save Handler (POST only)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/customization_groups.php');
    exit;
}

verifyCsrf();

$action = trim($_POST['action'] ?? '');

switch ($action) {

    case 'save':
        $groupId  = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        $name     = trim($_POST['name']        ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $type     = trim($_POST['type']        ?? '');
        $required = isset($_POST['is_required']) ? 1 : 0;
        $minSel   = max(0, (int)($_POST['min_select']  ?? 0));
        $maxSel   = max(0, (int)($_POST['max_select']  ?? 1));
        $sort     = max(0, (int)($_POST['sort_order']  ?? 0));

        // Validate inputs
        if ($name === '') {
            header('Location: /admin/customization_groups.php?error=name_required');
            exit;
        }
        if (!in_array($type, ['radio', 'checkbox'])) {
            header('Location: /admin/customization_groups.php?error=invalid_type');
            exit;
        }
        if ($maxSel > 0 && $maxSel < $minSel) {
            header('Location: /admin/customization_groups.php?error=invalid_minmax');
            exit;
        }

        if ($groupId > 0) {
            // Update existing group
            $stmt = $pdo->prepare(
                "UPDATE customization_groups
                 SET name=?, description=?, type=?, is_required=?, min_select=?, max_select=?, sort_order=?
                 WHERE id=?"
            );
            $stmt->execute([$name, $desc ?: null, $type, $required, $minSel, $maxSel, $sort, $groupId]);
        } else {
            // Insert new group
            $stmt = $pdo->prepare(
                "INSERT INTO customization_groups (name, description, type, is_required, min_select, max_select, sort_order)
                 VALUES (?,?,?,?,?,?,?)"
            );
            $stmt->execute([$name, $desc ?: null, $type, $required, $minSel, $maxSel, $sort]);
            $groupId = (int)$pdo->lastInsertId();
        }
        header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&msg=saved');
        exit;

    case 'delete':
        $groupId = (int)($_POST['group_id'] ?? 0);
        if ($groupId > 0) {
            $stmt = $pdo->prepare("DELETE FROM customization_groups WHERE id = ?");
            $stmt->execute([$groupId]);
        }
        header('Location: /admin/customization_groups.php?msg=deleted');
        exit;

    case 'assign':
        $groupId    = (int)($_POST['group_id']     ?? 0);
        $menuItemId = (int)($_POST['menu_item_id'] ?? 0);
        if ($groupId > 0 && $menuItemId > 0) {
            $stmt = $pdo->prepare(
                "INSERT IGNORE INTO menu_item_customizations (menu_item_id, group_id, sort_order)
                 VALUES (?,?,0)"
            );
            $stmt->execute([$menuItemId, $groupId]);
        }
        header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&msg=assigned');
        exit;

    case 'unassign':
        $groupId    = (int)($_POST['group_id']     ?? 0);
        $menuItemId = (int)($_POST['menu_item_id'] ?? 0);
        if ($groupId > 0 && $menuItemId > 0) {
            $stmt = $pdo->prepare(
                "DELETE FROM menu_item_customizations WHERE menu_item_id = ? AND group_id = ?"
            );
            $stmt->execute([$menuItemId, $groupId]);
        }
        header('Location: /admin/customization_group_edit.php?id=' . $groupId . '&msg=unassigned');
        exit;

    default:
        header('Location: /admin/customization_groups.php?error=invalid_action');
        exit;
}
