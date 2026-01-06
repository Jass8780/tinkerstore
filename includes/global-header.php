<?php
/**
 * Global Header Component
 * Invoice-style header with logo and centered "Quotation" text
 */

if (!function_exists('getBasePath')) {
    require_once __DIR__ . '/../config/config.php';
}
?>
<header class="global-header">
    <div class="header-logo">
        <img src="<?php echo getBasePath(); ?>assets/images/logo.png" alt="Tinkerstore Logo" class="company-logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="logo-text-brand" style="display: none;">
            <span class="logo-text-black">Tinkerstore<span class="logo-dot">.</span></span><span class="logo-text-blue">in</span>
        </div>
    </div>
    <div class="header-title">
        <h1>QUOTATION</h1>
    </div>
</header>

