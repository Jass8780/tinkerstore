<?php
/**
 * Bulk CSV Upload for Items
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

$error = '';
$success = '';
$results = ['success' => [], 'errors' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload error.';
    } elseif ($file['size'] > MAX_FILE_SIZE) {
        $error = 'File size exceeds maximum limit (5MB).';
    } elseif (!in_array($file['type'], ALLOWED_CSV_MIME) && 
              pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
        $error = 'Invalid file type. Please upload a CSV file.';
    } else {
        // Process CSV file
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle !== false) {
            $db = getDB();
            $lineNumber = 0;
            $existingCodes = [];
            
            // Get existing item codes
            $stmt = $db->query("SELECT item_code FROM items");
            $existingCodes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Read CSV line by line
            while (($data = fgetcsv($handle)) !== false) {
                $lineNumber++;
                
                // Skip header row
                if ($lineNumber === 1) {
                    continue;
                }
                
                // Validate row data
                if (count($data) < 4) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Insufficient columns. Expected: item_code, item_name, purchase_price, profit_percentage, category (optional)'
                    ];
                    continue;
                }
                
                $itemCode = trim($data[0]);
                $itemName = trim($data[1]);
                $purchasePrice = floatval(trim($data[2]));
                $profitPercentage = floatval(trim($data[3]));
                $category = isset($data[4]) ? trim($data[4]) : '';
                
                // Validation
                if (empty($itemCode) || empty($itemName)) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Item code and name are required'
                    ];
                    continue;
                }
                
                if ($purchasePrice <= 0) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Purchase price must be greater than 0'
                    ];
                    continue;
                }
                
                if (!in_array($profitPercentage, PROFIT_PERCENTAGES)) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Invalid profit percentage. Must be 5, 10, or 15'
                    ];
                    continue;
                }
                
                // Check for duplicate
                if (in_array($itemCode, $existingCodes)) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Duplicate item code: ' . $itemCode
                    ];
                    continue;
                }
                
                // Calculate selling price
                $sellingPrice = $purchasePrice + ($purchasePrice * $profitPercentage / 100);
                
                // Insert item
                try {
                    $stmt = $db->prepare("
                        INSERT INTO items (item_code, item_name, purchase_price, profit_percentage, selling_price, category)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$itemCode, $itemName, $purchasePrice, $profitPercentage, $sellingPrice, $category]);
                    
                    $results['success'][] = [
                        'line' => $lineNumber,
                        'item_code' => $itemCode,
                        'item_name' => $itemName
                    ];
                    
                    $existingCodes[] = $itemCode; // Track to prevent duplicates in same file
                } catch (PDOException $e) {
                    $results['errors'][] = [
                        'line' => $lineNumber,
                        'data' => implode(',', $data),
                        'message' => 'Database error: ' . $e->getMessage()
                    ];
                }
            }
            
            fclose($handle);
            
            if (count($results['success']) > 0 || count($results['errors']) > 0) {
                $success = 'CSV processing completed.';
            }
        } else {
            $error = 'Failed to read CSV file.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Upload Items - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo getAssetUrl('css/style.css'); ?>">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div style="display: flex; align-items: center; gap: var(--spacing-md);">
                    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
                    <a href="javascript:history.back()" class="back-button" title="Go Back"></a>
                    <div>
                        <div class="page-title">Bulk Upload Items (CSV)</div>
                        <div class="page-subtitle">Upload multiple items at once using CSV</div>
                    </div>
                </div>
                <a href="index.php" class="btn btn-outline">Back to List</a>
            </div>
            
            <div class="container">
        
        <div class="upload-info">
            <h3>CSV Format</h3>
            <p>Your CSV file should have the following columns (in order):</p>
            <ol>
                <li><strong>item_code</strong> - Unique item code (required)</li>
                <li><strong>item_name</strong> - Item name (required)</li>
                <li><strong>purchase_price</strong> - Purchase price (required, numeric)</li>
                <li><strong>profit_percentage</strong> - Profit percentage: 5, 10, or 15 (required)</li>
                <li><strong>category</strong> - Category (optional)</li>
            </ol>
            <p><strong>Note:</strong> The first row should be headers. Duplicate item codes will be rejected.</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <p>
                    <strong>Success:</strong> <?php echo count($results['success']); ?> items imported |
                    <strong>Errors:</strong> <?php echo count($results['errors']); ?> rows failed
                </p>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" class="form">
                <div class="form-group">
                    <label for="csv_file">Select CSV File</label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                    <small>Maximum file size: 5MB</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload and Process</button>
                    <a href="index.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
        
        <?php if (!empty($results['success']) || !empty($results['errors'])): ?>
            <div class="upload-results">
                <?php if (!empty($results['success'])): ?>
                    <div class="results-section">
                        <h3>Successfully Imported Items (<?php echo count($results['success']); ?>)</h3>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Line</th>
                                        <th>Item Code</th>
                                        <th>Item Name</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results['success'] as $item): ?>
                                        <tr>
                                            <td><?php echo $item['line']; ?></td>
                                            <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($results['errors'])): ?>
                    <div class="results-section">
                        <h3>Errors (<?php echo count($results['errors']); ?>)</h3>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Line</th>
                                        <th>Data</th>
                                        <th>Error Message</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results['errors'] as $error): ?>
                                        <tr>
                                            <td><?php echo $error['line']; ?></td>
                                            <td><code><?php echo htmlspecialchars($error['data']); ?></code></td>
                                            <td class="text-error"><?php echo htmlspecialchars($error['message']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>

