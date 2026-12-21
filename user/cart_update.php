<?php
// ============================================================
// MenuQR - Cart Update Handler (POST)
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}

$isXhr = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
         strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isXhr) {
    header('Content-Type: application/json');
}

if (empty($_SESSION['user_id'])) {
    if ($isXhr) {
        echo json_encode(['error' => 'login_required']);
        exit;
    }
    header('Location: /admin/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isXhr) {
        http_response_code(405);
        echo json_encode(['error' => 'method_not_allowed']);
        exit;
    }
    header('Location: /menu.php');
    exit;
}

// CSRF check — applies to both XHR and regular POST
$submittedToken = $_POST['csrf_token'] ?? '';
$storedToken    = $_SESSION['csrf_token'] ?? '';
if (!$submittedToken || !hash_equals($storedToken, $submittedToken)) {
    if ($isXhr) {
        http_response_code(403);
        echo json_encode(['error' => 'csrf_invalid']);
        exit;
    }
    http_response_code(403);
    die('Invalid or missing CSRF token.');
}

$userId     = (int)$_SESSION['user_id'];
$action     = $_POST['action']       ?? '';
$menuItemId = (int)($_POST['menu_item_id'] ?? 0);
$quantity   = (int)($_POST['quantity']     ?? 1);

if ($menuItemId <= 0) {
    if ($isXhr) { echo json_encode(['error' => 'invalid_item']); exit; }
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/menu.php'));
    exit;
}

switch ($action) {

    case 'add':
        // Verify item is available
        $chk = $pdo->prepare("SELECT id FROM menu_items WHERE id = ? AND availability = 1 LIMIT 1");
        $chk->execute([$menuItemId]);
        if (!$chk->fetch()) {
            if ($isXhr) { echo json_encode(['error' => 'item_unavailable']); exit; }
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/menu.php'));
            exit;
        }

        // Handle customization options
        if (!function_exists('getItemCustomizations')) {
            require_once __DIR__ . '/../config/customization.php';
        }
        $rawOptions        = $_POST['customization_options'] ?? [];
        $selectedOptionIds = array_values(array_filter(array_map('intval', (array)$rawOptions)));
        $custErrors        = [];
        if (!empty($selectedOptionIds)) {
            if (!validateCustomizationSelections($pdo, $menuItemId, $selectedOptionIds, $custErrors)) {
                if ($isXhr) { echo json_encode(['error' => 'cust_invalid', 'details' => $custErrors]); exit; }
                header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/menu.php'));
                exit;
            }
        }
        $extraPrice = empty($selectedOptionIds)
            ? 0.0
            : calculateCustomizationExtra($pdo, $menuItemId, $selectedOptionIds);
        $custData = empty($selectedOptionIds)
            ? null
            : json_encode(['option_ids' => $selectedOptionIds, 'extra_price' => $extraPrice]);

        $addQty = max(1, min(99, $quantity));
        $ins = $pdo->prepare(
            "INSERT INTO cart_items (user_id, menu_item_id, quantity, customization_data)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(99, quantity + ?), customization_data = VALUES(customization_data)"
        );
        $ins->execute([$userId, $menuItemId, $addQty, $custData, $addQty]);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE user_id = ?");
        $countStmt->execute([$userId]);
        $cartCount = (int)$countStmt->fetchColumn();

        if ($isXhr) { echo json_encode(['status' => 'ok', 'cart_count' => $cartCount]); exit; }
        break;

    case 'update':
        if ($quantity < 1)  $quantity = 1;
        if ($quantity > 99) $quantity = 99;
        $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND menu_item_id = ?");
        $upd->execute([$quantity, $userId, $menuItemId]);

        if ($isXhr) { echo json_encode(['status' => 'ok']); exit; }
        break;

    case 'remove':
        $del = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND menu_item_id = ?");
        $del->execute([$userId, $menuItemId]);

        if ($isXhr) { echo json_encode(['status' => 'ok']); exit; }
        break;

    default:
        if ($isXhr) { echo json_encode(['error' => 'unknown_action']); exit; }
        break;
}

// Non-XHR redirect
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/menu.php'));
exit;
