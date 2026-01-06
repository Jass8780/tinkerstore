<?php
/**
 * Delete Item from Saved Quotation
 * Tinkerstore Quotation Management System
 * Secure deletion via POST request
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

// Get quotation ID and item ID from POST
$quotationId = intval($_POST['quotation_id'] ?? 0);
$itemId = intval($_POST['item_id'] ?? 0);

// Validate IDs
if (!$quotationId || !$itemId) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid quotation ID or item ID']);
    exit;
}

$db = getDB();

try {
    // Start transaction
    $db->beginTransaction();
    
    // Verify quotation exists and user has access
    $stmt = $db->prepare("SELECT id, total_amount, subtotal_amount, gst_percentage, gst_amount FROM quotations WHERE id = ? AND created_by = ?");
    $stmt->execute([$quotationId, $_SESSION['user_id']]);
    $quotation = $stmt->fetch();
    
    if (!$quotation) {
        $db->rollBack();
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Quotation not found or access denied']);
        exit;
    }
    
    // Get the item to be deleted to recalculate totals
    $stmt = $db->prepare("SELECT total_price FROM quotation_items WHERE id = ? AND quotation_id = ?");
    $stmt->execute([$itemId, $quotationId]);
    $itemToDelete = $stmt->fetch();
    
    if (!$itemToDelete) {
        $db->rollBack();
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Item not found in quotation']);
        exit;
    }
    
    // Delete the quotation item
    $stmt = $db->prepare("DELETE FROM quotation_items WHERE id = ? AND quotation_id = ?");
    $stmt->execute([$itemId, $quotationId]);
    
    // Recalculate quotation totals
    $stmt = $db->prepare("SELECT SUM(total_price) as new_subtotal FROM quotation_items WHERE quotation_id = ?");
    $stmt->execute([$quotationId]);
    $result = $stmt->fetch();
    $newSubtotal = floatval($result['new_subtotal'] ?? 0);
    
    // Recalculate GST and total
    $gstPercentage = floatval($quotation['gst_percentage'] ?? 0);
    $newGstAmount = ($newSubtotal * $gstPercentage) / 100;
    $newTotal = $newSubtotal + $newGstAmount;
    
    // Update quotation totals
    $stmt = $db->prepare("UPDATE quotations SET subtotal_amount = ?, gst_amount = ?, total_amount = ? WHERE id = ?");
    $stmt->execute([$newSubtotal, $newGstAmount, $newTotal, $quotationId]);
    
    // Commit transaction
    $db->commit();
    
    // Return success response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Item removed successfully.',
        'totals' => [
            'subtotal' => $newSubtotal,
            'gst_amount' => $newGstAmount,
            'total' => $newTotal
        ]
    ]);
    exit;
    
} catch (PDOException $e) {
    // Rollback on error
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Unable to remove item. Please try again.'
    ]);
    exit;
}
?>

