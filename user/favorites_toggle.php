<?php
// ============================================================
// MenuQR - Favorites Toggle (AJAX POST handler)
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}

header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['error' => 'login_required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// CSRF check
$submittedToken = $_POST['csrf_token'] ?? '';
$storedToken    = $_SESSION['csrf_token'] ?? '';
if (!$submittedToken || !hash_equals($storedToken, $submittedToken)) {
    http_response_code(403);
    echo json_encode(['error' => 'csrf_invalid']);
    exit;
}

$userId     = (int)$_SESSION['user_id'];
$menuItemId = (int)($_POST['menu_item_id'] ?? 0);

if ($menuItemId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_item']);
    exit;
}

// Verify item exists
$chk = $pdo->prepare("SELECT id FROM menu_items WHERE id = ? LIMIT 1");
$chk->execute([$menuItemId]);
if (!$chk->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'item_not_found']);
    exit;
}

try {
    $ins = $pdo->prepare("INSERT INTO favorites (user_id, menu_item_id) VALUES (?, ?)");
    $ins->execute([$userId, $menuItemId]);
    echo json_encode(['status' => 'added']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        // Duplicate — remove instead
        $del = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND menu_item_id = ?");
        $del->execute([$userId, $menuItemId]);
        echo json_encode(['status' => 'removed']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'db_error']);
    }
}
