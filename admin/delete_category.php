<?php

// ============================================================
// MenuQR - Delete Category (POST handler — no UI)
// Only accepts POST requests from the confirmation modal.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// Reject anything that is not a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/categories.php');
    exit;
}

// Verify CSRF token
verifyCsrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    header('Location: /admin/categories.php?error=not_found');
    exit;
}

// Make sure the category actually exists
$stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    header('Location: /admin/categories.php?error=not_found');
    exit;
}

// Block deletion if the category still contains menu items
$stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE category_id = ?");
$stmt->execute([$id]);
$itemCount = (int) $stmt->fetchColumn();

if ($itemCount > 0) {
    header('Location: /admin/categories.php?error=has_items');
    exit;
}

// Safe to delete
$stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
$stmt->execute([$id]);

header('Location: /admin/categories.php?msg=deleted');
exit;
