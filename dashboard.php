<?php
/**
 * Employee Dashboard
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/config/config.php';
requireLogin();

$db = getDB();
$welcome = isset($_GET['welcome']) ? true : false;

// Get statistics
$stats = [];
$stats['total_items'] = $db->query("SELECT COUNT(*) FROM items")->fetchColumn();
$stats['total_quotations'] = $db->query("SELECT COUNT(*) FROM quotations")->fetchColumn();
$stats['total_kits'] = $db->query("SELECT COUNT(*) FROM kits")->fetchColumn();
$stats['today_quotations'] = $db->query("SELECT COUNT(*) FROM quotations WHERE date(created_at) = date('now')")->fetchColumn();

// Get recent quotations (last 5)
$recentQuotations = $db->query("
    SELECT q.*, u.full_name as created_by_name 
    FROM quotations q 
    LEFT JOIN users u ON q.created_by = u.id 
    ORDER BY q.created_at DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div style="display: flex; align-items: center; gap: var(--spacing-md);">
                    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
                    <div>
                        <div class="page-title">Dashboard</div>
                        <div class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</div>
                    </div>
                </div>
            </div>
            
            <div class="container">
                <?php if ($welcome): ?>
                    <div class="welcome-banner">
                        <h2>Welcome to Tinkerstore Quotation</h2>
                        <p>Create fast, accurate quotations effortlessly.</p>
                    </div>
                <?php endif; ?>
                
                        <!-- Statistics Cards -->
                <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <h3>Total Items</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_items']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-content">
                    <h3>Total Quotations</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_quotations']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🧰</div>
                <div class="stat-content">
                    <h3>Total Kits</h3>
                    <p class="stat-number"><?php echo number_format($stats['total_kits']); ?></p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3>Today's Quotations</h3>
                    <p class="stat-number"><?php echo number_format($stats['today_quotations']); ?></p>
                </div>
            </div>
                </div>
                
                <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-icon">📦</div>
                <h3>Item Master</h3>
                <p>Manage your product catalog</p>
                <a href="<?php echo getBasePath(); ?>items/index.php" class="btn btn-primary">Manage Items</a>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">📄</div>
                <h3>Create Quotation</h3>
                <p>Generate new quotations</p>
                <a href="<?php echo getBasePath(); ?>quotation/create.php" class="btn btn-primary">New Quotation</a>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">📊</div>
                <h3>View Quotations</h3>
                <p>Browse all quotations</p>
                <a href="<?php echo getBasePath(); ?>quotation/list.php" class="btn btn-primary">View All</a>
            </div>
            
            <div class="dashboard-card">
                <div class="card-icon">📤</div>
                <h3>Bulk Upload</h3>
                <p>Upload items via CSV</p>
                <a href="<?php echo getBasePath(); ?>items/upload.php" class="btn btn-primary">Upload CSV</a>
            </div>
                </div>
                
                <!-- Recent Quotations Section -->
                <div class="card" style="margin-top: var(--spacing-xl);">
                    <div class="card-header">
                        <h2 class="card-title">Recent Quotations</h2>
                    </div>
            <h2 style="margin-bottom: 1.5rem;">Recent Quotations</h2>
                    <?php if (empty($recentQuotations)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📄</div>
                            <div class="empty-state-title">No quotations yet</div>
                            <div class="empty-state-text">
                                Start creating quotations to see them here. Add items first, then create your first quotation!
                            </div>
                            <a href="<?php echo getBasePath(); ?>quotation/create.php" class="btn btn-primary" style="margin-top: var(--spacing-lg);">Create First Quotation</a>
                        </div>
                    <?php else: ?>
                        <div class="table-container" style="border: none; box-shadow: none;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Quotation Number</th>
                                        <th>Customer Name</th>
                                        <th>Total Amount</th>
                                        <th>Created By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentQuotations as $quote): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($quote['quotation_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($quote['customer_name'] ?? '-'); ?></td>
                                            <td><?php echo formatCurrency($quote['total_amount']); ?></td>
                                            <td><?php echo htmlspecialchars($quote['created_by_name'] ?? '-'); ?></td>
                                            <td><?php echo date('d M Y, h:i A', strtotime($quote['created_at'])); ?></td>
                                            <td>
                                                <a href="<?php echo getBasePath(); ?>quotation/view.php?id=<?php echo $quote['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top: var(--spacing-lg); text-align: center; padding-top: var(--spacing-lg); border-top: 1px solid var(--border-color);">
                            <a href="<?php echo getBasePath(); ?>quotation/list.php" class="btn btn-outline">View All Quotations</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

