<?php
/**
 * View Quotation Details
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: list.php');
    exit;
}

$db = getDB();

// Get quotation details
$stmt = $db->prepare("
    SELECT q.*, u.full_name as created_by_name 
    FROM quotations q 
    LEFT JOIN users u ON q.created_by = u.id 
    WHERE q.id = ?
");
$stmt->execute([$id]);
$quotation = $stmt->fetch();

if (!$quotation) {
    header('Location: list.php');
    exit;
}

// Get quotation items
$stmt = $db->prepare("
    SELECT qi.*, i.item_code, i.item_name, i.category
    FROM quotation_items qi
    JOIN items i ON qi.item_id = i.id
    WHERE qi.quotation_id = ?
    ORDER BY qi.id
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Quotation - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">Quotation Details</div>
                        <div class="page-subtitle"><?php echo htmlspecialchars($quotation['quotation_number']); ?></div>
                    </div>
                </div>
                <div class="page-actions">
                    <button onclick="window.print()" class="btn btn-primary">Print</button>
                    <a href="list.php" class="btn btn-outline">Back to List</a>
                </div>
            </div>
            
            <div class="container">
        
        <div class="quotation-view">
            <div class="quotation-header">
                <div class="quotation-info">
                    <h2>Quotation Number: <?php echo htmlspecialchars($quotation['quotation_number']); ?></h2>
                    <p><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($quotation['created_at'])); ?></p>
                </div>
            </div>
            
            <div class="quotation-section">
                <h3>Customer Information</h3>
                <div class="info-grid">
                    <div><strong>Name:</strong> <?php echo htmlspecialchars($quotation['customer_name']); ?></div>
                    <div><strong>Email:</strong> <?php echo htmlspecialchars($quotation['customer_email'] ?? '-'); ?></div>
                    <div><strong>Phone:</strong> <?php echo htmlspecialchars($quotation['customer_phone'] ?? '-'); ?></div>
                </div>
            </div>
            
            <div class="quotation-section">
                <h3>Items</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($item['category'] ?? '-'); ?></td>
                                    <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><strong><?php echo formatCurrency($item['total_price']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right"><strong>Grand Total:</strong></td>
                                <td><strong><?php echo formatCurrency($quotation['total_amount']); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <div class="quotation-footer">
                <p><strong>Created by:</strong> <?php echo htmlspecialchars($quotation['created_by_name']); ?></p>
            </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

