<?php
// ============================================================
// MenuQR - Save Review (create or update) — POST only
// Privacy: only the logged-in user's own reviews are written.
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

// Must be logged in
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'login_required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// CSRF check
$submitted = $_POST['csrf_token'] ?? '';
$stored    = $_SESSION['csrf_token'] ?? '';
if (!$submitted || !hash_equals($stored, $submitted)) {
    http_response_code(403);
    echo json_encode(['error' => 'csrf_invalid']);
    exit;
}

$userId     = (int)$_SESSION['user_id'];
$itemId     = (int)($_POST['menu_item_id'] ?? 0);
$rating     = (int)($_POST['rating']       ?? 0);
$comment    = trim($_POST['comment']       ?? '');

// Validate inputs
if ($itemId <= 0) {
    echo json_encode(['error' => 'invalid_item']);
    exit;
}
if ($rating < 1 || $rating > 5) {
    echo json_encode(['error' => 'Rating must be between 1 and 5.']);
    exit;
}
if (mb_strlen($comment) > 1000) {
    echo json_encode(['error' => 'Comment must be 1000 characters or fewer.']);
    exit;
}

// Confirm the menu item exists and is available
$chk = $pdo->prepare("SELECT id FROM menu_items WHERE id = ? LIMIT 1");
$chk->execute([$itemId]);
if (!$chk->fetch()) {
    echo json_encode(['error' => 'Menu item not found.']);
    exit;
}

// Upsert — one review per user per item (enforced by UNIQUE KEY)
$stmt = $pdo->prepare(
    "INSERT INTO reviews (user_id, menu_item_id, rating, comment, is_hidden)
     VALUES (?, ?, ?, ?, 0)
     ON DUPLICATE KEY UPDATE
         rating     = VALUES(rating),
         comment    = VALUES(comment),
         is_hidden  = 0,
         updated_at = NOW()"
);
$stmt->execute([$userId, $itemId, $rating, $comment ?: null]);

// Return updated average rating for this item (excludes hidden reviews)
$avgStmt = $pdo->prepare(
    "SELECT ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS total_reviews
     FROM reviews
     WHERE menu_item_id = ? AND is_hidden = 0"
);
$avgStmt->execute([$itemId]);
$stats = $avgStmt->fetch();

echo json_encode([
    'status'        => 'saved',
    'avg_rating'    => (float)($stats['avg_rating'] ?? 0),
    'total_reviews' => (int)($stats['total_reviews'] ?? 0),
]);
