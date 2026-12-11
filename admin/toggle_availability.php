<?php

// ============================================================
// MenuQR - Toggle Menu Item Availability (POST handler)
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/menu_items.php');
    exit;
}

verifyCsrf();

$id      = isset($_POST['id'])      ? (int) $_POST['id']      : 0;
$current = isset($_POST['current']) ? (int) $_POST['current'] : 0;

if ($id <= 0) {
    header('Location: /admin/menu_items.php?error=not_found');
    exit;
}

// Flip the availability value: 1 → 0 or 0 → 1
$newAvailability = $current === 1 ? 0 : 1;

$stmt = $pdo->prepare("UPDATE menu_items SET availability = ? WHERE id = ?");
$stmt->execute([$newAvailability, $id]);

header('Location: /admin/menu_items.php?msg=toggled');
exit;
