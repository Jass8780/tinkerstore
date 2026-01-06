<?php
/**
 * List All Quotations
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$db = getDB();
$search = sanitize($_GET['search'] ?? '');

// Build query
$query = "SELECT q.*, u.full_name as created_by_name 
          FROM quotations q 
          LEFT JOIN users u ON q.created_by = u.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (q.quotation_number LIKE ? OR q.customer_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY q.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$quotations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotations - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">All Quotations</div>
                        <div class="page-subtitle">View and manage all quotations</div>
                    </div>
                </div>
                <a href="create.php" class="btn btn-primary">Create New Quotation</a>
            </div>
            
            <div class="container">
        
        <div class="filters">
            <form method="GET" class="filter-form">
                <input type="text" name="search" placeholder="Search by quotation number or customer name..." 
                       value="<?php echo htmlspecialchars($search); ?>" class="form-control" required>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="list.php" class="btn btn-outline">Clear</a>
            </form>
        </div>
        
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Quotation Number</th>
                        <th>Customer Name</th>
                        <th>Status</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Total Amount</th>
                        <th>Created By</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quotations)): ?>
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 3rem;">
                                <div class="empty-state" style="padding: 0;">
                                    <div class="empty-state-icon">📄</div>
                                    <div class="empty-state-title">No quotations found</div>
                                    <div class="empty-state-text">
                                        <?php if (!empty($search)): ?>
                                            Try adjusting your search terms.
                                        <?php else: ?>
                                            Create your first quotation to get started.
                                        <?php endif; ?>
                                    </div>
                                    <?php if (empty($search)): ?>
                                        <a href="create.php" class="btn btn-primary" style="margin-top: 1rem;">Create First Quotation</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        function getStatusBadge($status) {
                            $statusColors = [
                                'Draft' => 'gray',
                                'Sent' => 'blue',
                                'Accepted' => 'green',
                                'Rejected' => 'red'
                            ];
                            $color = $statusColors[$status] ?? 'gray';
                            return '<span class="status-badge status-' . strtolower($status) . '" style="background-color: var(--' . $color . '-500);">' . htmlspecialchars($status) . '</span>';
                        }
                        foreach ($quotations as $quotation): 
                            $status = $quotation['status'] ?? 'Draft';
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($quotation['quotation_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($quotation['customer_name']); ?></td>
                                <td><?php echo getStatusBadge($status); ?></td>
                                <td><?php echo htmlspecialchars($quotation['customer_email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($quotation['customer_phone'] ?? '-'); ?></td>
                                <td><strong><?php echo formatCurrency($quotation['total_amount']); ?></strong></td>
                                <td><?php echo htmlspecialchars($quotation['created_by_name']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($quotation['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view.php?id=<?php echo $quotation['id']; ?>" class="btn btn-sm btn-outline" title="View">👁️</a>
                                        <button onclick="copyQuotation(<?php echo $quotation['id']; ?>, '<?php echo htmlspecialchars($quotation['quotation_number'], ENT_QUOTES); ?>')" 
                                                class="btn btn-sm btn-success" 
                                                title="Copy">📋</button>
                                        <a href="view.php?id=<?php echo $quotation['id']; ?>" class="btn btn-sm btn-outline" title="Print" target="_blank">🖨️</a>
                                        <button onclick="deleteQuotation(event, <?php echo $quotation['id']; ?>, '<?php echo htmlspecialchars($quotation['quotation_number'], ENT_QUOTES); ?>')" 
                                                class="btn btn-sm btn-danger" 
                                                title="Delete">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
    /**
     * Copy Quotation
     */
    function copyQuotation(id, quotationNumber) {
        if (!confirm('Copy this quotation?\n\nQuotation: ' + quotationNumber + '\n\nThis will create a duplicate with a new quotation number.')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('id', id);
        
        // Show loading state
        const buttons = document.querySelectorAll('[onclick*="copyQuotation(' + id + ')"]');
        buttons.forEach(btn => {
            btn.disabled = true;
            btn.textContent = 'Copying...';
        });
        
        fetch('<?php echo getBasePath(); ?>quotation/copy.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (typeof showToast !== 'undefined') {
                    showToast(data.message, 'success');
                } else {
                    alert(data.message);
                }
                // Reload page after a short delay
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                if (typeof showToast !== 'undefined') {
                    showToast(data.error || 'Unable to copy quotation. Please try again.', 'error');
                } else {
                    alert(data.error || 'Unable to copy quotation. Please try again.');
                }
                buttons.forEach(btn => {
                    btn.disabled = false;
                    btn.textContent = '📋 Copy';
                });
            }
        })
        .catch(error => {
            console.error('Copy error:', error);
            if (typeof showToast !== 'undefined') {
                showToast('Unable to copy quotation. Please try again.', 'error');
            } else {
                alert('Unable to copy quotation. Please try again.');
            }
            buttons.forEach(btn => {
                btn.disabled = false;
                btn.textContent = '📋 Copy';
            });
        });
    }
    
    /**
     * Delete Quotation with Confirmation
     */
    function deleteQuotation(event, id, quotationNumber) {
        // Prevent any default behavior
        event.preventDefault();
        event.stopPropagation();
        
        // Show confirmation dialog
        if (!confirm('Are you sure you want to delete this quotation?\n\nThis action cannot be undone.')) {
            return;
        }
        
        // Find the button that was clicked
        const clickedButton = event.target.closest('.btn-delete-quotation');
        if (!clickedButton) return;
        
        // Create form data
        const formData = new FormData();
        formData.append('id', id);
        
        // Disable all delete buttons during request
        const deleteButtons = document.querySelectorAll('.btn-delete-quotation');
        deleteButtons.forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.5';
        });
        
        // Send DELETE request
        fetch('<?php echo getBasePath(); ?>quotation/delete.php', {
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
                
                // Remove the row from table with fade effect
                const row = clickedButton.closest('tr');
                if (row) {
                    row.style.transition = 'opacity 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        // Check if table is empty
                        checkEmptyTable();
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
                    showToast(data.error || 'Unable to delete quotation. Please try again.', 'error');
                } else {
                    alert(data.error || 'Unable to delete quotation. Please try again.');
                }
                // Re-enable buttons
                deleteButtons.forEach(btn => {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                });
            }
        })
        .catch(error => {
            console.error('Delete error:', error);
            if (typeof showToast !== 'undefined') {
                showToast('Unable to delete quotation. Please try again.', 'error');
            } else {
                alert('Unable to delete quotation. Please try again.');
            }
            // Re-enable buttons
            deleteButtons.forEach(btn => {
                btn.disabled = false;
                btn.style.opacity = '1';
            });
        });
    }
    
    /**
     * Check if table is empty and show empty state
     */
    function checkEmptyTable() {
        const tbody = document.querySelector('.data-table tbody');
        if (!tbody) return;
        
        const rows = tbody.querySelectorAll('tr');
        
        // Filter out empty state rows
        const dataRows = Array.from(rows).filter(row => 
            !row.querySelector('.empty-state')
        );
        
        if (dataRows.length === 0 && rows.length > 0) {
            // Show empty state
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center" style="padding: 3rem;">
                        <div class="empty-state" style="padding: 0;">
                            <div class="empty-state-icon">📄</div>
                            <div class="empty-state-title">No quotations found</div>
                            <div class="empty-state-text">
                                Create your first quotation to get started.
                            </div>
                            <a href="create.php" class="btn btn-primary" style="margin-top: 1rem;">Create First Quotation</a>
                        </div>
                    </td>
                </tr>
            `;
        }
    }
    </script>
</body>
</html>

