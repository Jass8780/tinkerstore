<?php
/**
 * Application Configuration
 * Tinkerstore Quotation Management System
 */

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once __DIR__ . '/database.php';

// Application settings
define('APP_NAME', 'Tinkerstore Quotation System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/');

// Session timeout (30 minutes)
define('SESSION_TIMEOUT', 1800);

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_CSV_MIME', ['text/csv', 'text/plain', 'application/csv']);

// Profit percentage options
define('PROFIT_PERCENTAGES', [5, 10, 15]);

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Require login - redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Determine correct path to login page based on current script location
        $currentDir = dirname($_SERVER['SCRIPT_NAME']);
        $currentDir = str_replace('\\', '/', $currentDir);
        $currentDir = trim($currentDir, '/');
        
        if ($currentDir === '' || $currentDir === '.' || $currentDir === '/') {
            // We're at root level
            $loginPath = 'auth/login.php';
        } else {
            // We're in a subdirectory, go up one level
            $loginPath = '../auth/login.php';
        }
        
        header('Location: ' . $loginPath);
        exit;
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_destroy();
        
        // Determine correct path to login page
        $currentDir = dirname($_SERVER['SCRIPT_NAME']);
        $currentDir = str_replace('\\', '/', $currentDir);
        $currentDir = trim($currentDir, '/');
        
        if ($currentDir === '' || $currentDir === '.' || $currentDir === '/') {
            $loginPath = 'auth/login.php?timeout=1';
        } else {
            $loginPath = '../auth/login.php?timeout=1';
        }
        
        header('Location: ' . $loginPath);
        exit;
    }
    
    $_SESSION['last_activity'] = time();
}

/**
 * Get database connection
 */
function getDB() {
    return Database::getInstance()->getConnection();
}

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

/**
 * Generate quotation number
 */
function generateQuotationNumber() {
    return 'QT-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Get base path for URLs
 * Returns the relative path to project root based on current script location
 * Handles both Apache and PHP built-in server
 */
function getBasePath() {
    // Get the script name and normalize
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    // Handle different server configurations
    // For XAMPP/htdocs, the path might include the project folder name
    $scriptPath = str_replace('\\', '/', $scriptName);
    
    // Remove leading slash if present
    $scriptPath = ltrim($scriptPath, '/');
    
    // Get the directory part
    $currentDir = dirname($scriptPath);
    
    // Normalize: convert backslashes and handle special cases
    $currentDir = str_replace('\\', '/', $currentDir);
    $currentDir = trim($currentDir, '/');
    
    // If we're at root level (dashboard.php, index.php)
    if ($currentDir === '.' || $currentDir === '' || $currentDir === '/') {
        return '';
    }
    
    // Count how many directory levels deep we are
    // Examples:
    // items/index.php -> currentDir = 'items' -> levels = 0 -> need '../'
    // quotation/create.php -> currentDir = 'quotation' -> levels = 0 -> need '../'
    // subfolder/file.php -> currentDir = 'subfolder' -> levels = 0 -> need '../'
    
    $pathParts = explode('/', $currentDir);
    $levels = count($pathParts);
    
    // Build relative path back to root
    // Each level needs one '../'
    $basePath = '';
    for ($i = 0; $i < $levels; $i++) {
        $basePath .= '../';
    }
    
    return $basePath;
}

/**
 * Get absolute base URL path (including project folder)
 * Returns the full path from document root to project root
 */
function getBaseUrl() {
    // Get the script name
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    // Normalize path
    $scriptPath = str_replace('\\', '/', $scriptName);
    
    // Get directory part
    $dir = dirname($scriptPath);
    
    // Ensure it starts with /
    if (substr($dir, 0, 1) !== '/') {
        $dir = '/' . $dir;
    }
    
    // Remove trailing slash
    $dir = rtrim($dir, '/');
    
    // If we're at document root level, return empty or project folder
    if ($dir === '/' || $dir === '') {
        // Try to detect project folder from REQUEST_URI
        if (isset($_SERVER['REQUEST_URI'])) {
            $requestUri = strtok($_SERVER['REQUEST_URI'], '?');
            $requestUri = str_replace('\\', '/', $requestUri);
            $parts = explode('/', trim($requestUri, '/'));
            if (!empty($parts[0])) {
                return '/' . $parts[0];
            }
        }
        return '';
    }
    
    return $dir;
}

/**
 * Get absolute path to includes directory
 * Use this for include statements to avoid path issues
 */
function getIncludePath($file) {
    $projectRoot = dirname(__DIR__);
    return $projectRoot . '/includes/' . $file;
}

/**
 * Get absolute path to assets directory (for file system)
 */
function getAssetPath($file) {
    $projectRoot = dirname(__DIR__);
    return $projectRoot . '/assets/' . $file;
}

/**
 * Get URL path to assets (for HTML links)
 * Returns the URL path to assets directory
 */
function getAssetUrl($file) {
    $basePath = getBasePath();
    return $basePath . 'assets/' . $file;
}

/**
 * Get current page identifier for active navigation highlighting
 * Returns: 'dashboard', 'items', 'create', 'quotations', or ''
 */
function getCurrentPage() {
    // Get the script name from server
    $scriptName = $_SERVER['SCRIPT_NAME'];
    
    // Normalize paths (handle Windows backslashes)
    $scriptPath = str_replace('\\', '/', $scriptName);
    $scriptPath = ltrim($scriptPath, '/');
    
    // Extract filename and directory
    $fileName = basename($scriptPath, '.php');
    $dirName = dirname($scriptPath);
    $dirName = str_replace('\\', '/', $dirName);
    $dirName = trim($dirName, '/');
    
    // Handle root directory case
    if ($dirName === '.' || $dirName === '' || $dirName === '/') {
        $dirName = '';
    }
    
    // Split path into parts for easier checking
    $pathParts = array_filter(explode('/', $scriptPath));
    $pathParts = array_values($pathParts); // Re-index array
    
    // Priority order: Check specific cases first
    
    // 1. Dashboard detection (root level)
    if ($fileName === 'dashboard' || ($fileName === 'index' && empty($dirName))) {
        return 'dashboard';
    }
    
    // 2. Quotation section detection (must check before general items)
    if (in_array('quotation', $pathParts)) {
        // Specific check for create page
        if ($fileName === 'create') {
            return 'create';
        }
        // All other quotation pages (list, view, etc.)
        return 'quotations';
    }
    
    // 3. Kits section detection
    if (in_array('kits', $pathParts)) {
        return 'kits';
    }
    
    // 4. Items section detection
    if (in_array('items', $pathParts)) {
        return 'items';
    }
    
    // Default: if index.php at root
    if ($fileName === 'index' && empty($dirName)) {
        return 'dashboard';
    }
    
    // No match found
    return '';
}

/**
 * Get AI Guide suggestions based on current context
 */
function getAIGuideSuggestions($context = []) {
    if (!isLoggedIn()) {
        return [];
    }

    $db = getDB();
    $userId = $_SESSION['user_id'];
    $currentPage = getCurrentPage();
    
    // Get context data
    $itemsCount = $db->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $quotationsCount = $db->query("SELECT COUNT(*) FROM quotations")->fetchColumn();
    $kitsCount = $db->query("SELECT COUNT(*) FROM kits")->fetchColumn();
    
    // Get dismissed tips for this user
    $dismissedStmt = $db->prepare("SELECT DISTINCT rule_id, tip_message FROM ai_guide_dismissed WHERE user_id = ?");
    $dismissedStmt->execute([$userId]);
    $dismissed = [];
    while ($row = $dismissedStmt->fetch()) {
        if ($row['rule_id']) {
            $dismissed[] = $row['rule_id'];
        } else {
            $dismissed[] = $row['tip_message'];
        }
    }
    
    // Get all active rules
    $rulesStmt = $db->query("SELECT * FROM ai_guide_rules WHERE is_active = 1 ORDER BY priority DESC");
    $rules = $rulesStmt->fetchAll();
    
    $suggestions = [];
    
    foreach ($rules as $rule) {
        // Skip if already dismissed
        if (in_array($rule['id'], $dismissed) || in_array($rule['message'], $dismissed)) {
            continue;
        }
        
        $matches = false;
        
        // Check conditions
        switch ($rule['condition_type']) {
            case 'first_login':
                // Check if this is first login (no quotations, no items)
                if ($itemsCount == 0 && $quotationsCount == 0) {
                    $matches = true;
                }
                break;
                
            case 'items_count':
                if ($rule['condition_value'] == '0' && $itemsCount == 0) {
                    $matches = true;
                } elseif ($rule['condition_value'] == 'less_than_5' && $itemsCount > 0 && $itemsCount < 5) {
                    $matches = true;
                }
                break;
                
            case 'quotations_count':
                if ($rule['condition_value'] == '0' && $quotationsCount == 0) {
                    $matches = true;
                }
                break;
                
            case 'page':
                if ($rule['condition_value'] == $currentPage) {
                    $matches = true;
                }
                break;
        }
        
        if ($matches) {
            $suggestions[] = [
                'id' => $rule['id'],
                'message' => $rule['message'],
                'action' => $rule['suggested_action'],
                'priority' => $rule['priority']
            ];
            
            // Return highest priority suggestion first
            break;
        }
    }
    
    return $suggestions;
}

/**
 * Dismiss AI guide tip
 */
function dismissAIGuideTip($ruleId = null, $tipMessage = null) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $db = getDB();
    $userId = $_SESSION['user_id'];
    
    try {
        $stmt = $db->prepare("INSERT INTO ai_guide_dismissed (user_id, rule_id, tip_message) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $ruleId, $tipMessage]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
?>

