<?php

// ============================================================
// MenuQR - Delete Menu Item (POST handler — no UI)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/menu_items.php');
    exit;
}

verifyCsrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    header('Location: /admin/menu_items.php?error=not_found');
    exit;
}

// Load item so we can delete its image file
$stmt = $pdo->prepare("SELECT id, image FROM menu_items WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: /admin/menu_items.php?error=not_found');
    exit;
}

// Delete from database
$stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
$stmt->execute([$id]);

// Remove the image file if one exists
if ($item['image']) {
    $imagePath = __DIR__ . '/../uploads/menu/' . $item['image'];
    if (file_exists($imagePath)) {
        @unlink($imagePath);
    }
}

header('Location: /admin/menu_items.php?msg=deleted');
exit;
