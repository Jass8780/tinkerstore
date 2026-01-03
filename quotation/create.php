<?php
/**
 * Create New Quotation
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$db = getDB();
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_quotation'])) {
    $customerName = sanitize($_POST['customer_name'] ?? '');
    $customerEmail = sanitize($_POST['customer_email'] ?? '');
    $customerPhone = sanitize($_POST['customer_phone'] ?? '');
    $items = json_decode($_POST['quotation_items'] ?? '[]', true);
    
    if (empty($customerName)) {
        $error = 'Customer name is required.';
    } elseif (empty($items)) {
        $error = 'Please add at least one item to the quotation.';
    } else {
        try {
            $db->beginTransaction();
            
            // Calculate total
            $totalAmount = 0;
            foreach ($items as $item) {
                $totalAmount += floatval($item['total_price']);
            }
            
            // Generate quotation number
            $quotationNumber = generateQuotationNumber();
            
            // Insert quotation
            $stmt = $db->prepare("
                INSERT INTO quotations (quotation_number, customer_name, customer_email, customer_phone, total_amount, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$quotationNumber, $customerName, $customerEmail, $customerPhone, $totalAmount, $_SESSION['user_id']]);
            $quotationId = $db->lastInsertId();
            
            // Insert quotation items
            $stmt = $db->prepare("
                INSERT INTO quotation_items (quotation_id, item_id, quantity, unit_price, total_price)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            foreach ($items as $item) {
                $stmt->execute([
                    $quotationId,
                    intval($item['item_id']),
                    intval($item['quantity']),
                    floatval($item['unit_price']),
                    floatval($item['total_price'])
                ]);
            }
            
            $db->commit();
            $success = 'Quotation created successfully! Quotation Number: ' . $quotationNumber;
            
            // Clear form
            $_POST = [];
            $items = [];
        } catch (PDOException $e) {
            $db->rollBack();
            $error = 'Error creating quotation: ' . $e->getMessage();
        }
    }
}

// This page handles form submission only
// Search is handled via AJAX in search_items.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quotation - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo getAssetUrl('css/style.css'); ?>">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div style="display: flex; align-items: center; gap: var(--spacing-md);">
                    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
                    <a href="<?php echo getBasePath(); ?>dashboard.php" class="back-button" title="Back to Dashboard"></a>
                    <div>
                        <div class="page-title">Create New Quotation</div>
                        <div class="page-subtitle">Generate professional quotations quickly</div>
                    </div>
                </div>
                <a href="list.php" class="btn btn-outline">View All Quotations</a>
            </div>
            
            <div class="container">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <span>✕</span>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <span>✓</span>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="quotationForm" class="form-container">
                    <div class="form-section">
                        <h2>Customer Information</h2>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="customer_name">Customer Name <span class="required">*</span></label>
                                <input type="text" id="customer_name" name="customer_name" 
                                       value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" 
                                       placeholder="Enter customer name"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="customer_email">Email</label>
                                <input type="email" id="customer_email" name="customer_email" 
                                       value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>"
                                       placeholder="customer@example.com">
                            </div>
                            
                            <div class="form-group">
                                <label for="customer_phone">Phone</label>
                                <input type="text" id="customer_phone" name="customer_phone" 
                                       value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>"
                                       placeholder="+91 1234567890">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section" style="margin-top: var(--spacing-xl);">
                        <h2 style="margin-bottom: var(--spacing-lg);">Add Items</h2>
                        <div class="item-search" style="margin-bottom: var(--spacing-lg);">
                            <input type="text" id="item_search" placeholder="Search items by code or name..." 
                                   class="form-control">
                            <div id="search_results" class="search-results"></div>
                        </div>
                        
                        <div class="quotation-items">
                            <div class="table-container">
                                <table class="data-table" id="items_table">
                                    <thead>
                                        <tr>
                                            <th>Item Code</th>
                                            <th>Item Name</th>
                                            <th>Category</th>
                                            <th>Unit Price</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="items_tbody">
                                        <tr id="empty_row">
                                            <td colspan="7" class="text-center" style="padding: 3rem;">
                                                <div class="empty-state" style="padding: 0;">
                                                    <div class="empty-state-icon">📦</div>
                                                    <div class="empty-state-title">No items added</div>
                                                    <div class="empty-state-text">Search and add items above to create your quotation</div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5" class="text-right"><strong>Grand Total:</strong></td>
                                            <td><strong id="grand_total">₹0.00</strong></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <input type="hidden" name="quotation_items" id="quotation_items" value="[]">
                    <input type="hidden" name="save_quotation" value="1">
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Quotation</button>
                        <button type="button" class="btn btn-outline" onclick="clearForm()">Clear</button>
                        <a href="list.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
        const basePath = '<?php echo getBasePath(); ?>';
        let quotationItems = [];
        
        // Item search
        const itemSearch = document.getElementById('item_search');
        const searchResults = document.getElementById('search_results');
        
        itemSearch.addEventListener('input', function() {
            const term = this.value.trim();
            if (term.length < 2) {
                searchResults.innerHTML = '';
                return;
            }
            
            fetch(basePath + 'quotation/search_items.php?search=' + encodeURIComponent(term))
                .then(response => response.json())
                .then(items => {
                    if (items.length > 0) {
                        let resultsHTML = '<div class="search-results-list">';
                        items.forEach(item => {
                            resultsHTML += `
                                <div class="search-item" onclick="addItem(${item.id}, '${item.item_code}', '${item.item_name.replace(/'/g, "\\'")}', '${(item.category || '-').replace(/'/g, "\\'")}', ${item.selling_price})">
                                    <strong>${item.item_code}</strong> - ${item.item_name}
                                    <span class="item-price">₹${parseFloat(item.selling_price).toFixed(2)}</span>
                                </div>
                            `;
                        });
                        resultsHTML += '</div>';
                        searchResults.innerHTML = resultsHTML;
                    } else {
                        searchResults.innerHTML = '<div class="no-results">No items found</div>';
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    searchResults.innerHTML = '<div class="no-results">Error searching items</div>';
                });
        });
        
        // Close search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!itemSearch.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.innerHTML = '';
            }
        });
        
        // Add item to quotation
        function addItem(itemId, itemCode, itemName, category, unitPrice) {
            // Check if item already exists
            if (quotationItems.find(item => item.item_id == itemId)) {
                alert('Item already added to quotation.');
                return;
            }
            
            const item = {
                item_id: itemId,
                item_code: itemCode,
                item_name: itemName,
                category: category || '-',
                unit_price: parseFloat(unitPrice),
                quantity: 1,
                total_price: parseFloat(unitPrice)
            };
            
            quotationItems.push(item);
            updateItemsTable();
            itemSearch.value = '';
            searchResults.innerHTML = '';
        }
        
        // Update items table
        function updateItemsTable() {
            const tbody = document.getElementById('items_tbody');
            const emptyRow = document.getElementById('empty_row');
            
            if (quotationItems.length === 0) {
                tbody.innerHTML = '<tr id="empty_row"><td colspan="7" class="text-center">No items added yet. Search and add items above.</td></tr>';
                document.getElementById('grand_total').textContent = '₹0.00';
                document.getElementById('quotation_items').value = '[]';
                return;
            }
            
            let html = '';
            let grandTotal = 0;
            
            quotationItems.forEach((item, index) => {
                grandTotal += item.total_price;
                html += `
                    <tr>
                        <td>${item.item_code}</td>
                        <td>${item.item_name}</td>
                        <td>${item.category}</td>
                        <td>₹${item.unit_price.toFixed(2)}</td>
                        <td>
                            <input type="number" min="1" value="${item.quantity}" 
                                   onchange="updateQuantity(${index}, this.value)" 
                                   class="quantity-input">
                        </td>
                        <td>₹${item.total_price.toFixed(2)}</td>
                        <td>
                            <button type="button" onclick="removeItem(${index})" class="btn btn-sm btn-danger">Remove</button>
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
            document.getElementById('grand_total').textContent = '₹' + grandTotal.toFixed(2);
            document.getElementById('quotation_items').value = JSON.stringify(quotationItems);
        }
        
        // Update quantity
        function updateQuantity(index, quantity) {
            quantity = parseInt(quantity) || 1;
            if (quantity < 1) quantity = 1;
            
            quotationItems[index].quantity = quantity;
            quotationItems[index].total_price = quotationItems[index].unit_price * quantity;
            updateItemsTable();
        }
        
        // Remove item
        function removeItem(index) {
            quotationItems.splice(index, 1);
            updateItemsTable();
        }
        
        // Clear form
        function clearForm() {
            if (confirm('Are you sure you want to clear the form?')) {
                quotationItems = [];
                updateItemsTable();
                document.getElementById('quotationForm').reset();
            }
        }
    </script>
</body>
</html>

