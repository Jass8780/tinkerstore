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
                            <td colspan="8" class="text-center" style="padding: 3rem;">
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
                        <?php foreach ($quotations as $quotation): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($quotation['quotation_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($quotation['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($quotation['customer_email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($quotation['customer_phone'] ?? '-'); ?></td>
                                <td><strong><?php echo formatCurrency($quotation['total_amount']); ?></strong></td>
                                <td><?php echo htmlspecialchars($quotation['created_by_name']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($quotation['created_at'])); ?></td>
                                <td>
                                    <a href="view.php?id=<?php echo $quotation['id']; ?>" class="btn btn-sm btn-primary">View</a>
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
</body>
</html>

