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
    SELECT qi.*, i.item_code, i.item_name, i.category, i.unit, i.description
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
                        <div class="page-title">Quotation: <?php echo htmlspecialchars($quotation['quotation_number']); ?></div>
                    </div>
                </div>
                <div class="page-actions">
                    <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
                    <a href="list.php" class="btn btn-sm btn-outline">Back</a>
                </div>
            </div>
            
            <div class="container">
        
        <!-- Global Header (Print Only) -->
        <?php include __DIR__ . '/../includes/global-header.php'; ?>
        
        <div class="quotation-view">
            <div class="quotation-header">
                <div class="quotation-info">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: var(--spacing-sm);">
                        <div>
                            <p style="margin: 0; font-size: 0.875rem;">
                                <strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($quotation['created_at'])); ?>
                            </p>
                        </div>
                        <?php 
                        $status = $quotation['status'] ?? 'Draft';
                        $statusColors = ['Draft' => 'gray', 'Sent' => 'blue', 'Accepted' => 'green', 'Rejected' => 'red'];
                        $statusColor = $statusColors[$status] ?? 'gray';
                        ?>
                        <span class="status-badge status-<?php echo strtolower($status); ?>" style="background-color: var(--<?php echo $statusColor; ?>-500);">
                            <?php echo htmlspecialchars($status); ?>
                        </span>
                    </div>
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
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr data-item-id="<?php echo $item['id']; ?>">
                                    <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                    <td>
                                        <div><?php echo htmlspecialchars($item['item_name']); ?></div>
                                        <?php if (!empty($item['description'])): ?>
                                            <small style="color: var(--text-secondary); font-size: 0.875rem;">
                                                <?php echo htmlspecialchars($item['description']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['category'] ?? '-'); ?></td>
                                    <td>
                                        <?php echo formatCurrency($item['unit_price']); ?>
                                        <br><small style="color: var(--text-secondary);">/<?php echo htmlspecialchars($item['unit'] ?? 'pcs'); ?></small>
                                    </td>
                                    <td><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit'] ?? 'pcs'); ?></td>
                                    <td><strong><?php echo formatCurrency($item['total_price']); ?></strong></td>
                                    <td>
                                        <button onclick="deleteQuotationItem(<?php echo $item['id']; ?>, <?php echo $id; ?>, '<?php echo htmlspecialchars($item['item_name'], ENT_QUOTES); ?>')" 
                                                class="btn-delete-item" 
                                                title="Remove item from quotation">🗑️</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right"><strong>Subtotal:</strong></td>
                                <td id="view-subtotal"><strong><?php echo formatCurrency($quotation['subtotal_amount'] ?? $quotation['total_amount']); ?></strong></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- GST Breakdown -->
            <?php 
            $subtotal = $quotation['subtotal_amount'] ?? $quotation['total_amount'];
            $gstPercentage = $quotation['gst_percentage'] ?? 0;
            $gstAmount = $quotation['gst_amount'] ?? 0;
            $grandTotal = $quotation['total_amount'];
            ?>
            <div class="gst-section">
                <div class="gst-breakup">
                    <div class="gst-row">
                        <span>Subtotal:</span>
                        <span id="view-gst-subtotal"><?php echo formatCurrency($subtotal); ?></span>
                    </div>
                    <?php if ($gstPercentage > 0): ?>
                    <div class="gst-row">
                        <span>GST (<?php echo number_format($gstPercentage, 0); ?>%):</span>
                        <span id="view-gst-amount"><?php echo formatCurrency($gstAmount); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="gst-row total-row">
                        <span>Grand Total:</span>
                        <span id="view-grand-total"><?php echo formatCurrency($grandTotal); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Signature & Stamp Section -->
            <div class="quotation-signature">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-placeholder">
                        <p><strong>Authorized Signature</strong></p>
                    </div>
                    <div class="stamp-container">
                        <img src="<?php echo getBasePath(); ?>assets/images/company-stamp.png" alt="Company Stamp" class="company-stamp" onerror="this.style.display='none';">
                    </div>
                </div>
            </div>
            
            <div class="quotation-footer">
                <p><strong>Created by:</strong> <?php echo htmlspecialchars($quotation['created_by_name']); ?></p>
            </div>
            
            <!-- Company Address Footer (Print Only) -->
            <div class="company-address-footer">
                55. PARSHOTTAM NAGAR, B/H BHAVNATH SOCIETY, CHANDLODIA, Ahmedabad, Ahmedabad, Gujarat, 380061
            </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
    /**
     * Delete Item from Saved Quotation
     */
    function deleteQuotationItem(itemId, quotationId, itemName) {
        // Soft confirmation
        if (!confirm('Remove this item from quotation?\n\nItem: ' + itemName + '\n\nThis action cannot be undone.')) {
            return;
        }
        
        // Find the button that was clicked
        const clickedButton = event.target.closest('.btn-delete-item');
        if (!clickedButton) return;
        
        // Create form data
        const formData = new FormData();
        formData.append('quotation_id', quotationId);
        formData.append('item_id', itemId);
        
        // Disable delete button during request
        clickedButton.disabled = true;
        clickedButton.style.opacity = '0.5';
        
        // Send DELETE request
        fetch('<?php echo getBasePath(); ?>quotation/delete_item.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                if (typeof showToast !== 'undefined') {
                    showToast(data.message, 'success');
                } else {
                    alert(data.message);
                }
                
                // Remove the row with fade effect
                const row = clickedButton.closest('tr');
                if (row) {
                    row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(-20px)';
                    setTimeout(() => {
                        row.remove();
                        
                        // Update totals
                        if (data.totals) {
                            const formatCurrency = (amount) => '₹' + parseFloat(amount).toFixed(2);
                            document.getElementById('view-subtotal').innerHTML = '<strong>' + formatCurrency(data.totals.subtotal) + '</strong>';
                            document.getElementById('view-gst-subtotal').textContent = formatCurrency(data.totals.subtotal);
                            document.getElementById('view-gst-amount').textContent = formatCurrency(data.totals.gst_amount);
                            document.getElementById('view-grand-total').textContent = formatCurrency(data.totals.total);
                        }
                        
                        // Check if table is empty
                        checkEmptyQuotationTable();
                    }, 300);
                } else {
                    // Fallback: reload page
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            } else {
                // Show error message
                if (typeof showToast !== 'undefined') {
                    showToast(data.error || 'Unable to remove item. Please try again.', 'error');
                } else {
                    alert(data.error || 'Unable to remove item. Please try again.');
                }
                clickedButton.disabled = false;
                clickedButton.style.opacity = '1';
            }
        })
        .catch(error => {
            console.error('Delete error:', error);
            if (typeof showToast !== 'undefined') {
                showToast('Unable to remove item. Please try again.', 'error');
            } else {
                alert('Unable to remove item. Please try again.');
            }
            clickedButton.disabled = false;
            clickedButton.style.opacity = '1';
        });
    }
    
    /**
     * Check if quotation table is empty
     */
    function checkEmptyQuotationTable() {
        const tbody = document.querySelector('.data-table tbody');
        if (!tbody) return;
        
        const rows = tbody.querySelectorAll('tr');
        const dataRows = Array.from(rows).filter(row => 
            row.querySelector('td') && !row.querySelector('.empty-state')
        );
        
        if (dataRows.length === 0) {
            // Show empty state
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center" style="padding: 3rem;">
                        <div class="empty-state" style="padding: 0;">
                            <div class="empty-state-icon">📦</div>
                            <div class="empty-state-title">No items in this quotation</div>
                            <div class="empty-state-text">
                                All items have been removed from this quotation.
                            </div>
                        </div>
                    </td>
                </tr>
            `;
        }
    }
    </script>
</body>
</html>

