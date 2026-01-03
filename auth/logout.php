<?php
/**
 * Logout Handler
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';

// Destroy session
session_destroy();

// Redirect to login
$basePath = getBasePath();
header('Location: ' . $basePath . 'auth/login.php');
exit;
?>

