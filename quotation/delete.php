<?php
/**
 * Delete Quotation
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

// Get quotation ID from POST
$id = intval($_POST['id'] ?? 0);

// Validate quotation ID
if (!$id) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid quotation ID']);
    exit;
}

$db = getDB();

try {
    // Start transaction
    $db->beginTransaction();
    
    // Check if quotation exists
    $stmt = $db->prepare("SELECT id, quotation_number FROM quotations WHERE id = ?");
    $stmt->execute([$id]);
    $quotation = $stmt->fetch();
    
    if (!$quotation) {
        $db->rollBack();
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Quotation not found']);
        exit;
    }
    
    // Delete quotation items (CASCADE should handle this, but explicit for safety)
    $stmt = $db->prepare("DELETE FROM quotation_items WHERE quotation_id = ?");
    $stmt->execute([$id]);
    
    // Delete quotation
    $stmt = $db->prepare("DELETE FROM quotations WHERE id = ?");
    $stmt->execute([$id]);
    
    // Commit transaction
    $db->commit();
    
    // Return success response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Quotation deleted successfully.',
        'quotation_number' => $quotation['quotation_number']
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
        'error' => 'Unable to delete quotation. Please try again.'
    ]);
    exit;
}
?>

