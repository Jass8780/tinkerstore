<?php
/**
 * Footer
 * Tinkerstore Quotation Management System
 */
if (!isLoggedIn() || isset($hideFooter)) {
    // Only show footer on login page or if explicitly hidden
    echo '<footer class="main-footer">
        <div class="footer-content">
            <p>&copy; ' . date('Y') . ' Tinkerstore Quotation System. All rights reserved.</p>
        </div>
    </footer>';
}

// Include toast notifications on all pages
include __DIR__ . '/toast.php';

// Include AI Guide on all pages (except login)
if (isLoggedIn() && !isset($hideAIGuide)) {
    include __DIR__ . '/ai-guide.php';
}
?>

