<?php
/**
 * AI Guide API Endpoint
 * Handles AI guide suggestions and dismissals
 */

require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'get_suggestions') {
    $suggestions = getAIGuideSuggestions();
    
    echo json_encode([
        'success' => true,
        'suggestions' => $suggestions
    ]);
    
} elseif ($action === 'dismiss') {
    $ruleId = intval($_POST['rule_id'] ?? 0);
    $tipMessage = sanitize($_POST['tip_message'] ?? '');
    
    if (dismissAIGuideTip($ruleId ?: null, $tipMessage ?: null)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to dismiss tip']);
    }
    
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
?>

