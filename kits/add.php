<?php
/**
 * Add New Kit
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$db = getDB();
$error = '';
$success = '';

// Get all items for selection
$itemsStmt = $db->query("SELECT id, item_code, item_name, selling_price FROM items ORDER BY item_name");
$allItems = $itemsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kitCode = sanitize($_POST['kit_code'] ?? '');
    $kitName = sanitize($_POST['kit_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $items = $_POST['items'] ?? [];
    
    // Validation
    if (empty($kitCode) || empty($kitName)) {
        $error = 'Kit code and name are required.';
    } elseif (empty($items)) {
        $error = 'Please add at least one item to the kit.';
    } else {
        // Check for duplicate kit code
        $stmt = $db->prepare("SELECT id FROM kits WHERE kit_code = ?");
        $stmt->execute([$kitCode]);
        if ($stmt->fetch()) {
            $error = 'Kit code already exists.';
        } else {
            try {
                $db->beginTransaction();
                
                // Calculate total price
                $totalPrice = 0;
                foreach ($items as $item) {
                    if (isset($item['item_id']) && isset($item['quantity'])) {
                        $itemId = intval($item['item_id']);
                        $quantity = intval($item['quantity']);
                        $itemStmt = $db->prepare("SELECT selling_price FROM items WHERE id = ?");
                        $itemStmt->execute([$itemId]);
                        $itemData = $itemStmt->fetch();
                        if ($itemData) {
                            $totalPrice += floatval($itemData['selling_price']) * $quantity;
                        }
                    }
                }
                
                // Insert kit
                $stmt = $db->prepare("
                    INSERT INTO kits (kit_code, kit_name, description, category, total_price, created_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$kitCode, $kitName, $description, $category, $totalPrice, $_SESSION['user_id']]);
                $kitId = $db->lastInsertId();
                
                // Insert kit items
                $stmt = $db->prepare("
                    INSERT INTO kit_items (kit_id, item_id, quantity, unit_price, total_price)
                    VALUES (?, ?, ?, ?, ?)
                ");
                
                foreach ($items as $item) {
                    if (isset($item['item_id']) && isset($item['quantity'])) {
                        $itemId = intval($item['item_id']);
                        $quantity = intval($item['quantity']);
                        $itemStmt = $db->prepare("SELECT selling_price FROM items WHERE id = ?");
                        $itemStmt->execute([$itemId]);
                        $itemData = $itemStmt->fetch();
                        if ($itemData) {
                            $unitPrice = floatval($itemData['selling_price']);
                            $itemTotal = $unitPrice * $quantity;
                            $stmt->execute([$kitId, $itemId, $quantity, $unitPrice, $itemTotal]);
                        }
                    }
                }
                
                $db->commit();
                $success = 'Kit added successfully!';
                $_POST = [];
                $items = [];
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error adding kit: ' . $e->getMessage();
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
    <title>Add Kit - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">Add New Kit</div>
                        <div class="page-subtitle">Create a kit by combining multiple items</div>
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
            <form method="POST" action="" id="kitForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="kit_code">Kit Code <span class="required">*</span></label>
                        <input type="text" id="kit_code" name="kit_code" 
                               value="<?php echo htmlspecialchars($_POST['kit_code'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" 
                               value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>" 
                               placeholder="Optional">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="kit_name">Kit Name <span class="required">*</span></label>
                    <input type="text" id="kit_name" name="kit_name" 
                           value="<?php echo htmlspecialchars($_POST['kit_name'] ?? ''); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" 
                              placeholder="Optional description"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-section">
                    <h3>Add Items to Kit</h3>
                    <div id="kit_items">
                        <div class="kit-item-row">
                            <select name="items[0][item_id]" class="form-control" required>
                                <option value="">Select Item</option>
                                <?php foreach ($allItems as $item): ?>
                                    <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['selling_price']; ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['item_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="items[0][quantity]" placeholder="Qty" min="1" value="1" class="form-control" style="max-width: 100px;" required>
                            <span class="item-total">₹0.00</span>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addItemRow()">+ Add Item</button>
                    <div style="margin-top: 1rem; font-weight: 600;">
                        Total Kit Price: <span id="kit_total">₹0.00</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Kit</button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
            </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
        let itemCount = 1;
        
        function addItemRow() {
            const itemsHtml = `
                <div class="kit-item-row" style="display: flex; gap: 0.5rem; margin-bottom: 0.5rem; align-items: center;">
                    <select name="items[${itemCount}][item_id]" class="form-control item-select" required>
                        <option value="">Select Item</option>
                        <?php foreach ($allItems as $item): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['selling_price']; ?>">
                                <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['item_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="items[${itemCount}][quantity]" placeholder="Qty" min="1" value="1" class="form-control item-qty" style="max-width: 100px;" required>
                    <span class="item-total">₹0.00</span>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">Remove</button>
                </div>
            `;
            document.getElementById('kit_items').insertAdjacentHTML('beforeend', itemsHtml);
            itemCount++;
            attachEventListeners();
        }
        
        function removeItem(btn) {
            btn.closest('.kit-item-row').remove();
            calculateTotal();
        }
        
        function attachEventListeners() {
            document.querySelectorAll('.item-select, .item-qty').forEach(el => {
                el.addEventListener('change', calculateTotal);
                el.addEventListener('input', calculateTotal);
            });
        }
        
        function calculateTotal() {
            let total = 0;
            document.querySelectorAll('.kit-item-row').forEach(row => {
                const select = row.querySelector('.item-select');
                const qtyInput = row.querySelector('.item-qty');
                const totalSpan = row.querySelector('.item-total');
                
                if (select && qtyInput && totalSpan) {
                    const price = parseFloat(select.selectedOptions[0]?.dataset.price || 0);
                    const qty = parseFloat(qtyInput.value || 0);
                    const itemTotal = price * qty;
                    total += itemTotal;
                    totalSpan.textContent = '₹' + itemTotal.toFixed(2);
                }
            });
            document.getElementById('kit_total').textContent = '₹' + total.toFixed(2);
        }
        
        attachEventListeners();
    </script>
    
    <style>
        .kit-item-row {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            align-items: center;
        }
        .kit-item-row select {
            flex: 1;
        }
        .item-total {
            min-width: 80px;
            font-weight: 600;
            color: var(--primary-color);
        }
    </style>
</body>
</html>

