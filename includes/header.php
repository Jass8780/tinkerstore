<?php
/**
 * Header Navigation
 * Tinkerstore Quotation Management System
 */

// Ensure config is loaded (should already be loaded, but safety check)
if (!function_exists('getBasePath')) {
    require_once __DIR__ . '/../config/config.php';
}
?>
<header class="main-header">
    <div class="header-content">
        <div class="logo">
            <a href="<?php echo getBasePath(); ?>dashboard.php" style="text-decoration: none; color: inherit;">
                <h1>Tinkerstore</h1>
            </a>
        </div>
        <nav class="main-nav">
            <?php 
            $currentPage = getCurrentPage();
            // Only one page should be active at a time
            ?>
            <a href="<?php echo getBasePath(); ?>dashboard.php" class="nav-home <?php echo ($currentPage === 'dashboard') ? 'active' : ''; ?>">🏠 Home</a>
            <a href="<?php echo getBasePath(); ?>items/index.php" class="<?php echo ($currentPage === 'items') ? 'active' : ''; ?>">📦 Items</a>
            <a href="<?php echo getBasePath(); ?>kits/index.php" class="<?php echo ($currentPage === 'kits') ? 'active' : ''; ?>">🧰 Kits</a>
            <a href="<?php echo getBasePath(); ?>quotation/create.php" class="<?php echo ($currentPage === 'create') ? 'active' : ''; ?>">📄 New Quotation</a>
            <a href="<?php echo getBasePath(); ?>quotation/list.php" class="<?php echo ($currentPage === 'quotations') ? 'active' : ''; ?>">📊 Quotations</a>
        </nav>
        <div class="user-menu">
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="<?php echo getBasePath(); ?>auth/logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
    </div>
</header>

