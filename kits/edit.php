<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM kits WHERE id = ?");
$stmt->execute([$id]);
$kit = $stmt->fetch();

if (!$kit) {
    header('Location: index.php');
    exit;
}

// Redirect to add page for now - full edit can be implemented later
header('Location: index.php');
exit;
?>

