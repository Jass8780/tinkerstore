<?php
/**
 * Copy/Duplicate Quotation
 * Tinkerstore Quotation Management System
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid quotation ID']);
    exit;
}

$db = getDB();

try {
    $db->beginTransaction();
    
    // Get original quotation
    $stmt = $db->prepare("SELECT * FROM quotations WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    $originalQuotation = $stmt->fetch();
    
    if (!$originalQuotation) {
        $db->rollBack();
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Quotation not found or access denied']);
        exit;
    }
    
    // Get quotation items
    $stmt = $db->prepare("SELECT * FROM quotation_items WHERE quotation_id = ?");
    $stmt->execute([$id]);
    $quotationItems = $stmt->fetchAll();
    
    if (empty($quotationItems)) {
        $db->rollBack();
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Cannot copy quotation with no items']);
        exit;
    }
    
    // Generate new quotation number
    $newQuotationNumber = generateQuotationNumber();
    
    // Insert new quotation (copy with new number and Draft status)
    $stmt = $db->prepare("
        INSERT INTO quotations (
            quotation_number, customer_name, customer_email, customer_phone,
            subtotal_amount, gst_percentage, gst_amount, total_amount,
            validity_days, status, created_by
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft', ?)
    ");
    $stmt->execute([
        $newQuotationNumber,
        $originalQuotation['customer_name'],
        $originalQuotation['customer_email'],
        $originalQuotation['customer_phone'],
        $originalQuotation['subtotal_amount'],
        $originalQuotation['gst_percentage'],
        $originalQuotation['gst_amount'],
        $originalQuotation['total_amount'],
        $originalQuotation['validity_days'],
        $_SESSION['user_id']
    ]);
    
    $newQuotationId = $db->lastInsertId();
    
    // Copy quotation items
    $stmt = $db->prepare("
        INSERT INTO quotation_items (quotation_id, item_id, quantity, unit_price, total_price)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($quotationItems as $item) {
        $stmt->execute([
            $newQuotationId,
            $item['item_id'],
            $item['quantity'],
            $item['unit_price'],
            $item['total_price']
        ]);
    }
    
    $db->commit();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Quotation copied successfully! New Quotation Number: ' . $newQuotationNumber,
        'quotation_id' => $newQuotationId,
        'quotation_number' => $newQuotationNumber
    ]);
    exit;
    
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Unable to copy quotation. Please try again.'
    ]);
    exit;
}
?>

