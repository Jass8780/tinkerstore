<?php
/**
 * Server Information and Diagnostics
 * Use this to test if Apache can access PHP files
 */
echo "<h1>Server Information</h1>";
echo "<h2>PHP is Working!</h2>";
echo "<p><strong>Current Directory:</strong> " . __DIR__ . "</p>";
echo "<p><strong>Script Name:</strong> " . ($_SERVER['SCRIPT_NAME'] ?? 'N/A') . "</p>";
echo "<p><strong>Request URI:</strong> " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "</p>";
echo "<p><strong>Document Root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "</p>";
echo "<p><strong>Server Name:</strong> " . ($_SERVER['SERVER_NAME'] ?? 'N/A') . "</p>";

echo "<h2>File System Check</h2>";
$files = ['index.php', 'dashboard.php', 'auth/login.php', 'config/config.php'];
foreach ($files as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    echo "<p><strong>$file:</strong> " . ($exists ? '✓ EXISTS' : '✗ NOT FOUND') . "</p>";
}

echo "<h2>Quick Links</h2>";
echo "<p><a href='index.php'>Go to Index</a></p>";
echo "<p><a href='dashboard.php'>Go to Dashboard</a></p>";
echo "<p><a href='auth/login.php'>Go to Login</a></p>";
?>

