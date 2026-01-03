<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDB();

try {
    $stmt = $db->prepare("DELETE FROM kits WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: index.php?success=Kit deleted successfully');
    exit;
} catch (PDOException $e) {
    header('Location: index.php?error=Error deleting kit');
    exit;
}
?>

