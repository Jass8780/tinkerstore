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
        $validityDays = intval($_POST['validity_days'] ?? 30);
        $status = sanitize($_POST['status'] ?? 'Draft');
        $items = json_decode($_POST['quotation_items'] ?? '[]', true);
        
        if (empty($customerName)) {
            $error = 'Customer name is required.';
        } elseif (empty($items)) {
            $error = 'Please add at least one item to the quotation.';
        } else {
            try {
                $db->beginTransaction();
                
                // Calculate subtotal
                $subtotalAmount = 0;
                foreach ($items as $item) {
                    $subtotalAmount += floatval($item['total_price']);
                }
                
                // Get GST percentage and calculate GST
                $gstPercentage = floatval($_POST['gst_percentage'] ?? 18);
                $gstAmount = ($subtotalAmount * $gstPercentage) / 100;
                $totalAmount = $subtotalAmount + $gstAmount;
                
                // Generate quotation number
                $quotationNumber = generateQuotationNumber();
                
                // Insert quotation
                $stmt = $db->prepare("
                    INSERT INTO quotations (quotation_number, customer_name, customer_email, customer_phone, subtotal_amount, gst_percentage, gst_amount, total_amount, validity_days, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$quotationNumber, $customerName, $customerEmail, $customerPhone, $subtotalAmount, $gstPercentage, $gstAmount, $totalAmount, $validityDays, $status, $_SESSION['user_id']]);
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
                    </div>
                </div>
                <a href="list.php" class="btn btn-sm btn-outline">View All</a>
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
                            
                            <div class="form-group">
                                <label for="validity_days">Validity (Days)</label>
                                <input type="number" id="validity_days" name="validity_days" 
                                       value="<?php echo htmlspecialchars($_POST['validity_days'] ?? '30'); ?>"
                                       placeholder="30"
                                       min="1"
                                       required>
                                <small style="color: var(--text-secondary); font-size: 0.875rem; display: block; margin-top: 0.25rem;">Quotation valid for how many days?</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="status">Status <span class="required">*</span></label>
                                <select id="status" name="status" required>
                                    <option value="Draft" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Draft') ? 'selected' : 'selected'; ?>>Draft</option>
                                    <option value="Sent" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Sent') ? 'selected' : ''; ?>>Sent</option>
                                    <option value="Accepted" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Accepted') ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="Rejected" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                </select>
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
                                            <td colspan="5" class="text-right"><strong>Subtotal:</strong></td>
                                            <td><strong id="subtotal_amount">₹0.00</strong></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        <!-- GST Calculation Section -->
                        <div class="gst-section">
                            <div class="gst-selection">
                                <label>GST (%):</label>
                                <div class="gst-options">
                                    <div class="gst-option">
                                        <input type="radio" id="gst_5" name="gst_percentage" value="5" onchange="calculateGST()">
                                        <label for="gst_5">5%</label>
                                    </div>
                                    <div class="gst-option">
                                        <input type="radio" id="gst_18" name="gst_percentage" value="18" checked onchange="calculateGST()">
                                        <label for="gst_18">18%</label>
                                    </div>
                                    <div class="gst-option">
                                        <input type="radio" id="gst_22" name="gst_percentage" value="22" onchange="calculateGST()">
                                        <label for="gst_22">22%</label>
                                    </div>
                                </div>
                            </div>
                            <div class="gst-breakup">
                                <div class="gst-row">
                                    <span>Subtotal:</span>
                                    <span id="gst_subtotal">₹0.00</span>
                                </div>
                                <div class="gst-row">
                                    <span>GST Amount:</span>
                                    <span id="gst_amount_display">₹0.00</span>
                                </div>
                                <div class="gst-row total-row">
                                    <span>Grand Total:</span>
                                    <span id="grand_total">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <input type="hidden" name="quotation_items" id="quotation_items" value="[]">
                    <input type="hidden" name="save_quotation" value="1">
                    
                    <div class="form-actions-quotation">
                        <button type="submit" class="btn btn-primary btn-large">Save Quotation</button>
                        <div class="form-actions-secondary">
                            <button type="button" class="btn btn-outline" onclick="clearForm()">Clear</button>
                            <a href="list.php" class="btn btn-outline">Cancel</a>
                        </div>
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
                            const unit = item.unit || 'pcs';
                            const description = item.description || '';
                            resultsHTML += `
                                <div class="search-item" onclick="addItem(${item.id}, '${item.item_code}', '${item.item_name.replace(/'/g, "\\'")}', '${(item.category || '-').replace(/'/g, "\\'")}', ${item.selling_price}, '${unit.replace(/'/g, "\\'")}', '${description.replace(/'/g, "\\'")}')">
                                    <div>
                                        <strong>${item.item_code}</strong> - ${item.item_name}
                                        ${description ? '<small style="display: block; color: var(--text-secondary); margin-top: 0.25rem;">' + description + '</small>' : ''}
                                    </div>
                                    <div>
                                        <span class="item-unit">${unit}</span>
                                        <span class="item-price">₹${parseFloat(item.selling_price).toFixed(2)}</span>
                                    </div>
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
        function addItem(itemId, itemCode, itemName, category, unitPrice, unit, description) {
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
                unit: unit || 'pcs',
                description: description || '',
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
                document.getElementById('subtotal_amount').textContent = '₹0.00';
                calculateGST();
                document.getElementById('quotation_items').value = '[]';
                return;
            }
            
            let html = '';
            let subtotal = 0;
            
            quotationItems.forEach((item, index) => {
                subtotal += item.total_price;
                html += `
                    <tr data-item-index="${index}">
                        <td>${item.item_code}</td>
                        <td>
                            <div>${item.item_name}</div>
                            ${item.description ? '<small style="color: var(--text-secondary); font-size: 0.875rem;">' + item.description + '</small>' : ''}
                        </td>
                        <td>${item.category}</td>
                        <td>₹${item.unit_price.toFixed(2)}<br><small style="color: var(--text-secondary);">/${item.unit || 'pcs'}</small></td>
                        <td>
                            <input type="number" min="1" value="${item.quantity}" 
                                   onchange="updateQuantity(${index}, this.value)" 
                                   class="quantity-input">
                        </td>
                        <td>₹${item.total_price.toFixed(2)}</td>
                        <td>
                            <button type="button" onclick="deleteItem(${index})" class="btn-delete-item" title="Remove item from quotation">🗑️</button>
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
            document.getElementById('subtotal_amount').textContent = '₹' + subtotal.toFixed(2);
            calculateGST();
            document.getElementById('quotation_items').value = JSON.stringify(quotationItems);
        }
        
        // Calculate GST and Grand Total
        function calculateGST() {
            const subtotalText = document.getElementById('subtotal_amount').textContent.replace('₹', '').replace(',', '');
            const subtotal = parseFloat(subtotalText) || 0;
            
            const gstPercentage = parseFloat(document.querySelector('input[name="gst_percentage"]:checked')?.value || 18);
            const gstAmount = (subtotal * gstPercentage) / 100;
            const grandTotal = subtotal + gstAmount;
            
            document.getElementById('gst_subtotal').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('gst_amount_display').textContent = '₹' + gstAmount.toFixed(2);
            document.getElementById('grand_total').textContent = '₹' + grandTotal.toFixed(2);
        }
        
        // Update quantity
        function updateQuantity(index, quantity) {
            quantity = parseInt(quantity) || 1;
            if (quantity < 1) quantity = 1;
            
            quotationItems[index].quantity = quantity;
            quotationItems[index].total_price = quotationItems[index].unit_price * quantity;
            updateItemsTable();
        }
        
        // Delete item with confirmation
        function deleteItem(index) {
            const item = quotationItems[index];
            if (!item) return;
            
            // Soft confirmation
            if (!confirm('Remove this item from quotation?\n\nItem: ' + item.item_name + '\nCode: ' + item.item_code)) {
                return;
            }
            
            // Find and animate row removal
            const tbody = document.getElementById('items_tbody');
            const row = tbody.querySelector(`tr[data-item-index="${index}"]`);
            
            if (row) {
                // Animate row removal
                row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                
                // Remove item from array after animation starts
                setTimeout(() => {
                    quotationItems.splice(index, 1);
                    updateItemsTable();
                    
                    // Show success feedback
                    if (typeof showToast !== 'undefined') {
                        showToast('Item removed successfully', 'success');
                    }
                }, 300);
            } else {
                // Fallback: remove immediately
                quotationItems.splice(index, 1);
                updateItemsTable();
                
                if (typeof showToast !== 'undefined') {
                    showToast('Item removed successfully', 'success');
                }
            }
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

