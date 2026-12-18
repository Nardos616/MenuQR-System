<?php
// ============================================================
// MenuQR - Customization Data Endpoint (AJAX GET, no login required)
// Returns JSON: groups and options for a menu item.
// ============================================================

if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}
if (!function_exists('getItemCustomizations')) {
    require_once __DIR__ . '/../config/customization.php';
}

header('Content-Type: application/json');

$itemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;

// Validate item_id
if ($itemId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid item ID']);
    exit;
}

// Verify item exists and is available
$stmt = $pdo->prepare("SELECT id, food_name, price FROM menu_items WHERE id = ? AND availability = 1 LIMIT 1");
$stmt->execute([$itemId]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
    echo json_encode(['error' => 'Item not found']);
    exit;
}

$groups = getItemCustomizations($pdo, $itemId);

echo json_encode([
    'item_id'            => $itemId,
    'item_name'          => $item['food_name'],
    'base_price'         => (float)$item['price'],
    'has_customizations' => !empty($groups),
    'groups'             => $groups,
]);
exit;
