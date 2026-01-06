<?php
/**
 * Add New Item
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemCode = sanitize($_POST['item_code'] ?? '');
    $itemName = sanitize($_POST['item_name'] ?? '');
    $purchasePrice = floatval($_POST['purchase_price'] ?? 0);
    $profitPercentage = floatval($_POST['profit_percentage'] ?? 0);
    $category = sanitize($_POST['category'] ?? '');
    $unit = sanitize($_POST['unit'] ?? 'pcs');
    $description = sanitize($_POST['description'] ?? '');
    
    // Validation
    if (empty($itemCode) || empty($itemName)) {
        $error = 'Item code and name are required.';
    } elseif ($purchasePrice <= 0) {
        $error = 'Purchase price must be greater than 0.';
    } elseif (!in_array($profitPercentage, PROFIT_PERCENTAGES)) {
        $error = 'Invalid profit percentage.';
    } else {
        // Calculate selling price
        $sellingPrice = $purchasePrice + ($purchasePrice * $profitPercentage / 100);
        
        $db = getDB();
        
        // Check for duplicate item code
        $stmt = $db->prepare("SELECT id FROM items WHERE item_code = ?");
        $stmt->execute([$itemCode]);
        if ($stmt->fetch()) {
            $error = 'Item code already exists.';
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO items (item_code, item_name, purchase_price, profit_percentage, selling_price, category, unit, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$itemCode, $itemName, $purchasePrice, $profitPercentage, $sellingPrice, $category, $unit, $description]);
                
                $success = 'Item added successfully!';
                // Clear form data
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'Error adding item: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Item - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">Add New Item</div>
                        <div class="page-subtitle">Add a new product to your catalog</div>
                    </div>
                </div>
                <a href="index.php" class="btn btn-outline">Back to List</a>
            </div>
            
            <div class="container">
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="" class="form">
                <div class="form-group">
                    <label for="item_code">Item Code <span class="required">*</span></label>
                    <input type="text" id="item_code" name="item_code" 
                           value="<?php echo htmlspecialchars($_POST['item_code'] ?? ''); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="item_name">Item Name <span class="required">*</span></label>
                    <input type="text" id="item_name" name="item_name" 
                           value="<?php echo htmlspecialchars($_POST['item_name'] ?? ''); ?>" 
                           required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="purchase_price">Purchase Price <span class="required">*</span></label>
                        <input type="number" id="purchase_price" name="purchase_price" 
                               step="0.01" min="0.01"
                               value="<?php echo htmlspecialchars($_POST['purchase_price'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="profit_percentage">Profit Percentage <span class="required">*</span></label>
                        <select id="profit_percentage" name="profit_percentage" required>
                            <option value="">Select...</option>
                            <?php foreach (PROFIT_PERCENTAGES as $percent): ?>
                                <option value="<?php echo $percent; ?>" 
                                        <?php echo (isset($_POST['profit_percentage']) && $_POST['profit_percentage'] == $percent) ? 'selected' : ''; ?>>
                                    <?php echo $percent; ?>%
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="selling_price">Selling Price (Auto-calculated)</label>
                    <input type="text" id="selling_price" readonly class="readonly">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" 
                               value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>" 
                               placeholder="Optional">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit">Unit <span class="required">*</span></label>
                        <select id="unit" name="unit" required>
                            <option value="pcs" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'pcs') ? 'selected' : 'selected'; ?>>pcs</option>
                            <option value="set" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'set') ? 'selected' : ''; ?>>set</option>
                            <option value="box" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'box') ? 'selected' : ''; ?>>box</option>
                            <option value="meter" <?php echo (isset($_POST['unit']) && $_POST['unit'] == 'meter') ? 'selected' : ''; ?>>meter</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" 
                              placeholder="Optional description of the item"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Item</button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
        // Auto-calculate selling price
        document.getElementById('purchase_price').addEventListener('input', calculateSellingPrice);
        document.getElementById('profit_percentage').addEventListener('change', calculateSellingPrice);
        
        function calculateSellingPrice() {
            const purchasePrice = parseFloat(document.getElementById('purchase_price').value) || 0;
            const profitPercentage = parseFloat(document.getElementById('profit_percentage').value) || 0;
            
            if (purchasePrice > 0 && profitPercentage > 0) {
                const sellingPrice = purchasePrice + (purchasePrice * profitPercentage / 100);
                document.getElementById('selling_price').value = '₹' + sellingPrice.toFixed(2);
            } else {
                document.getElementById('selling_price').value = '';
            }
        }
    </script>
</body>
</html>

