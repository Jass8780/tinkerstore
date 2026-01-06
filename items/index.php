<?php
/**
 * Item Master - List All Items
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$db = getDB();
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');

// Build query
$query = "SELECT * FROM items WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (item_code LIKE ? OR item_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Get all categories for filter (with error handling if column doesn't exist)
$categories = [];
try {
    $catStmt = $db->query("SELECT DISTINCT category FROM items WHERE category IS NOT NULL ORDER BY category");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Category column doesn't exist yet, will be added by migration
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item Master - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">Item Master</div>
                        <div class="page-subtitle">Manage your product catalog</div>
                    </div>
                </div>
                <div class="page-actions">
                    <a href="add.php" class="btn btn-primary">Add New Item</a>
                    <a href="upload.php" class="btn btn-secondary">Bulk Upload CSV</a>
                </div>
            </div>
            
            <div class="container">
        
        <div class="filters">
            <form method="GET" class="filter-form">
                <input type="text" name="search" placeholder="Search by code or name..." 
                       value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="index.php" class="btn btn-outline">Clear</a>
            </form>
        </div>
        
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Purchase Price</th>
                        <th>Profit %</th>
                        <th>Selling Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 3rem;">
                                <div class="empty-state" style="padding: 0;">
                                    <div class="empty-state-icon">📦</div>
                                    <div class="empty-state-title">No items found</div>
                                    <div class="empty-state-text">
                                        <?php if (!empty($search) || !empty($category)): ?>
                                            Try adjusting your search or filters.
                                        <?php else: ?>
                                            Get started by adding your first item to the catalog.
                                        <?php endif; ?>
                                    </div>
                                    <?php if (empty($search) && empty($category)): ?>
                                        <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Add Your First Item</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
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
                                <td><?php echo htmlspecialchars($item['unit'] ?? 'pcs'); ?></td>
                                <td><?php echo formatCurrency($item['purchase_price']); ?></td>
                                <td><?php echo $item['profit_percentage']; ?>%</td>
                                <td><strong><?php echo formatCurrency($item['selling_price']); ?></strong></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete.php?id=<?php echo $item['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this item?')">Delete</a>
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

