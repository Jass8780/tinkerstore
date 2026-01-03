<?php
/**
 * Sidebar Navigation
 * Modern sidebar with icons and labels
 */

if (!function_exists('getBasePath')) {
    require_once __DIR__ . '/../config/config.php';
}

$currentPage = getCurrentPage();
?>
<div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo getBasePath(); ?>dashboard.php" class="sidebar-logo">
            <span>Tinkerstore</span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <a href="<?php echo getBasePath(); ?>dashboard.php" 
           class="nav-item <?php echo ($currentPage === 'dashboard') ? 'active' : ''; ?>">
            <span class="nav-item-icon">🏠</span>
            <span class="nav-item-label">Dashboard</span>
        </a>
        
        <a href="<?php echo getBasePath(); ?>items/index.php" 
           class="nav-item <?php echo ($currentPage === 'items') ? 'active' : ''; ?>">
            <span class="nav-item-icon">📦</span>
            <span class="nav-item-label">Items</span>
        </a>
        
        <a href="<?php echo getBasePath(); ?>kits/index.php" 
           class="nav-item <?php echo ($currentPage === 'kits') ? 'active' : ''; ?>">
            <span class="nav-item-icon">🧰</span>
            <span class="nav-item-label">Kits</span>
        </a>
        
        <a href="<?php echo getBasePath(); ?>quotation/create.php" 
           class="nav-item <?php echo ($currentPage === 'create') ? 'active' : ''; ?>">
            <span class="nav-item-icon">📄</span>
            <span class="nav-item-label">New Quotation</span>
        </a>
        
        <a href="<?php echo getBasePath(); ?>quotation/list.php" 
           class="nav-item <?php echo ($currentPage === 'quotations') ? 'active' : ''; ?>">
            <span class="nav-item-icon">📊</span>
            <span class="nav-item-label">Quotations</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        <a href="<?php echo getBasePath(); ?>auth/logout.php" class="logout-btn" style="margin-top: 0.75rem; display: block; text-align: center;">
            Logout
        </a>
    </div>
</aside>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

// Close sidebar on window resize if > 1024px
window.addEventListener('resize', function() {
    if (window.innerWidth > 1024) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    }
});
</script>

