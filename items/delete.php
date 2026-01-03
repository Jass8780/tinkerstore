<?php
/**
 * Delete Item
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDB();

// Check if item exists
$stmt = $db->prepare("SELECT id FROM items WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    header('Location: index.php');
    exit;
}

// Delete item
try {
    $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: index.php?deleted=1');
    exit;
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode('Error deleting item: ' . $e->getMessage()));
    exit;
}
?>

