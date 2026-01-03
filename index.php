<?php
/**
 * Tinkerstore Quotation Management System
 * Main Entry Point - Redirects to login or dashboard
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get base path for redirects
function getBasePathForRedirect() {
    $scriptName = $_SERVER['SCRIPT_NAME'];
    $scriptPath = str_replace('\\', '/', $scriptName);
    $scriptPath = ltrim($scriptPath, '/');
    $currentDir = dirname($scriptPath);
    $currentDir = str_replace('\\', '/', $currentDir);
    $currentDir = trim($currentDir, '/');
    
    if ($currentDir === '.' || $currentDir === '' || $currentDir === '/') {
        return '';
    }
    
    $pathParts = explode('/', $currentDir);
    $levels = count($pathParts);
    $basePath = '';
    for ($i = 0; $i < $levels; $i++) {
        $basePath .= '../';
    }
    return $basePath;
}

$basePath = getBasePathForRedirect();

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $basePath . 'dashboard.php');
    exit;
} else {
    header('Location: ' . $basePath . 'auth/login.php');
    exit;
}
?>

