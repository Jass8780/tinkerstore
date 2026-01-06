<?php
/**
 * Search Items API (for quotation)
 * Returns JSON results
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

$searchTerm = sanitize($_GET['search'] ?? '');
$results = [];

if (!empty($searchTerm) && strlen($searchTerm) >= 2) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, item_code, item_name, selling_price, category, unit, description 
        FROM items 
        WHERE item_code LIKE ? OR item_name LIKE ? 
        LIMIT 10
    ");
    $searchPattern = "%$searchTerm%";
    $stmt->execute([$searchPattern, $searchPattern]);
    $items = $stmt->fetchAll();
    
    foreach ($items as $item) {
        $results[] = [
            'id' => $item['id'],
            'item_code' => $item['item_code'],
            'item_name' => $item['item_name'],
            'category' => $item['category'] ?? '-',
            'unit' => $item['unit'] ?? 'pcs',
            'description' => $item['description'] ?? '',
            'selling_price' => $item['selling_price']
        ];
    }
}

echo json_encode($results);
exit;
?>

