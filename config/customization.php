<?php
// ============================================================
// MenuQR - Customization Helper Functions
// ============================================================

// Load database connection if not already loaded
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/database.php';
    define('MENUQR_DB_LOADED', true);
}

/**
 * Returns all customization groups and their options for a menu item.
 */
function getItemCustomizations(PDO $pdo, int $menuItemId): array {
    $stmt = $pdo->prepare(
        "SELECT g.id, g.name, g.description, g.type, g.is_required,
                g.min_select, g.max_select, g.sort_order AS group_sort
         FROM customization_groups g
         INNER JOIN menu_item_customizations mic ON mic.group_id = g.id
         WHERE mic.menu_item_id = :item_id
         ORDER BY mic.sort_order, g.sort_order, g.id"
    );
    $stmt->execute([':item_id' => $menuItemId]);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($groups as &$group) {
        $optStmt = $pdo->prepare(
            "SELECT id, name, extra_price, is_default, is_active, sort_order
             FROM customization_options
             WHERE group_id = :gid AND is_active = 1
             ORDER BY sort_order, id"
        );
        $optStmt->execute([':gid' => $group['id']]);
        $group['options'] = $optStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($group);
    return $groups;
}

/**
 * Calculates total extra price for the given option IDs, re-verified against DB.
 */
function calculateCustomizationExtra(PDO $pdo, int $menuItemId, array $selectedOptionIds): float {
    if (empty($selectedOptionIds)) return 0.0;
    $placeholders = implode(',', array_fill(0, count($selectedOptionIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT co.extra_price
         FROM customization_options co
         INNER JOIN menu_item_customizations mic ON mic.group_id = co.group_id
         WHERE co.id IN ($placeholders)
           AND mic.menu_item_id = ?
           AND co.is_active = 1"
    );
    $params = array_merge(array_values($selectedOptionIds), [$menuItemId]);
    $stmt->execute($params);
    $rows  = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total = 0.0;
    foreach ($rows as $row) { $total += (float) $row['extra_price']; }
    return $total;
}

/**
 * Validates that customization selections satisfy all required groups and min/max rules.
 */
function validateCustomizationSelections(PDO $pdo, int $menuItemId, array $selectedOptionIds, array &$errors): bool {
    $errors = [];
    $groups = getItemCustomizations($pdo, $menuItemId);
    $groupSelections = [];
    foreach ($groups as $group) {
        $groupSelections[$group['id']] = [];
        foreach ($group['options'] as $opt) {
            if (in_array((int)$opt['id'], array_map('intval', $selectedOptionIds))) {
                $groupSelections[$group['id']][] = (int)$opt['id'];
            }
        }
    }
    foreach ($groups as $group) {
        $gid   = (int)$group['id'];
        $count = count($groupSelections[$gid] ?? []);
        if ($group['is_required'] && $count === 0) {
            $errors[] = "'{$group['name']}' is required.";
        }
        if ($count < (int)$group['min_select']) {
            $errors[] = "'{$group['name']}' requires at least {$group['min_select']} selection(s).";
        }
        if ((int)$group['max_select'] > 0 && $count > (int)$group['max_select']) {
            $errors[] = "'{$group['name']}' allows at most {$group['max_select']} selection(s).";
        }
    }
    return empty($errors);
}
