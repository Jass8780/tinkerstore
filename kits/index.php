<?php
/**
 * Kits Master - List All Kits
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$db = getDB();
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');

// Build query
// Check if created_by column exists (for backward compatibility)
$hasCreatedBy = false;
try {
    $testStmt = $db->query("PRAGMA table_info(kits)");
    $kitCols = $testStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($kitCols as $col) {
        if ($col['name'] === 'created_by') {
            $hasCreatedBy = true;
            break;
        }
    }
} catch (PDOException $e) {
    // Column check failed, assume it doesn't exist
}

if ($hasCreatedBy) {
    $query = "SELECT k.*, u.full_name as created_by_name FROM kits k 
              LEFT JOIN users u ON k.created_by = u.id WHERE 1=1";
} else {
    $query = "SELECT k.*, NULL as created_by_name FROM kits k WHERE 1=1";
}

$params = [];

if (!empty($search)) {
    $query .= " AND (k.kit_code LIKE ? OR k.kit_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($category)) {
    $query .= " AND k.category = ?";
    $params[] = $category;
}

$query .= " ORDER BY k.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$kits = $stmt->fetchAll();

// Get all categories for filter (with error handling)
$categories = [];
try {
    $catStmt = $db->query("SELECT DISTINCT category FROM kits WHERE category IS NOT NULL ORDER BY category");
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
    <title>Kits Management - <?php echo APP_NAME; ?></title>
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
                        <div class="page-title">Kits Management</div>
                        <div class="page-subtitle">Manage product kits and bundles</div>
                    </div>
                </div>
                <div class="page-actions">
                    <a href="add.php" class="btn btn-primary">Add New Kit</a>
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
                        <th>Kit Code</th>
                        <th>Kit Name</th>
                        <th>Category</th>
                        <th>Total Price</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kits)): ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 3rem;">
                                <div class="empty-state" style="padding: 0;">
                                    <div class="empty-state-icon">🧰</div>
                                    <div class="empty-state-title">No kits found</div>
                                    <div class="empty-state-text">
                                        <?php if (!empty($search) || !empty($category)): ?>
                                            Try adjusting your search or filters.
                                        <?php else: ?>
                                            Create your first kit by combining multiple items together.
                                        <?php endif; ?>
                                    </div>
                                    <?php if (empty($search) && empty($category)): ?>
                                        <a href="add.php" class="btn btn-primary" style="margin-top: 1rem;">Create Your First Kit</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kits as $kit): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($kit['kit_code']); ?></td>
                                <td><?php echo htmlspecialchars($kit['kit_name']); ?></td>
                                <td><?php echo htmlspecialchars($kit['category'] ?? '-'); ?></td>
                                <td><?php echo formatCurrency($kit['total_price']); ?></td>
                                <td><?php echo htmlspecialchars($kit['created_by_name'] ?? '-'); ?></td>
                                <td><?php echo date('d M Y', strtotime($kit['created_at'])); ?></td>
                                <td>
                                    <a href="view.php?id=<?php echo $kit['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    <a href="edit.php?id=<?php echo $kit['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete.php?id=<?php echo $kit['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this kit?')">Delete</a>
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

