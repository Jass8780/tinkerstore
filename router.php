<?php
/**
 * Router script for PHP built-in server
 * Handles routing for the Tinkerstore Quotation Management System
 */

$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];

// Remove query string
$requestUri = strtok($requestUri, '?');

// Get the base directory
$baseDir = __DIR__;
$requestedFile = $baseDir . $requestUri;

// If the request is for a directory, look for index.php
if (is_dir($requestedFile)) {
    $indexFile = rtrim($requestedFile, '/') . '/index.php';
    if (file_exists($indexFile)) {
        $_SERVER['SCRIPT_NAME'] = $requestUri . '/index.php';
        require $indexFile;
        return true;
    }
}

// If the requested file exists and is a PHP file, serve it
if (file_exists($requestedFile) && is_file($requestedFile)) {
    if (pathinfo($requestedFile, PATHINFO_EXTENSION) === 'php') {
        require $requestedFile;
        return true;
    }
    // For non-PHP files (CSS, JS, images, etc.), return false to let PHP server handle it
    return false;
}

// Check if it's a file that doesn't exist - try appending .php
if (!file_exists($requestedFile)) {
    $phpFile = $requestedFile . '.php';
    if (file_exists($phpFile)) {
        require $phpFile;
        return true;
    }
}

// If it's the root, serve index.php
if ($requestUri === '/' || $requestUri === '') {
    require $baseDir . '/index.php';
    return true;
}

// If nothing matches, return 404
header('HTTP/1.0 404 Not Found');
echo '404 Not Found';
return false;

