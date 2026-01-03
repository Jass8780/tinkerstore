<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT k.*, u.full_name as created_by_name FROM kits k LEFT JOIN users u ON k.created_by = u.id WHERE k.id = ?");
$stmt->execute([$id]);
$kit = $stmt->fetch();

if (!$kit) {
    header('Location: index.php');
    exit;
}

// Get kit items
$itemsStmt = $db->prepare("
    SELECT ki.*, i.item_code, i.item_name 
    FROM kit_items ki 
    JOIN items i ON ki.item_id = i.id 
    WHERE ki.kit_id = ?
");
$itemsStmt->execute([$id]);
$kitItems = $itemsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Kit - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo getAssetUrl('css/style.css'); ?>">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div style="display: flex; align-items: center; gap: var(--spacing-md);">
                    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
                    <a href="javascript:history.back()" class="back-button" title="Go Back"></a>
                    <div>
                        <div class="page-title">Kit Details</div>
                        <div class="page-subtitle"><?php echo htmlspecialchars($kit['kit_name']); ?></div>
                    </div>
                </div>
                <a href="edit.php?id=<?php echo $kit['id']; ?>" class="btn btn-primary">Edit</a>
            </div>
            
            <div class="container">
        
        <div class="form-container">
            <h3><?php echo htmlspecialchars($kit['kit_name']); ?></h3>
            <p><strong>Kit Code:</strong> <?php echo htmlspecialchars($kit['kit_code']); ?></p>
            <p><strong>Category:</strong> <?php echo htmlspecialchars($kit['category'] ?? '-'); ?></p>
            <p><strong>Total Price:</strong> <?php echo formatCurrency($kit['total_price']); ?></p>
            <?php if ($kit['description']): ?>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($kit['description']); ?></p>
            <?php endif; ?>
            
            <h4 style="margin-top: 2rem;">Kit Items</h4>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kitItems as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo formatCurrency($item['unit_price']); ?></td>
                            <td><?php echo formatCurrency($item['total_price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

