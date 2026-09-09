<?php
// ============ php_api/mark_alert_seen.php ============
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $alert_id = $_POST['alert_id'] ?? '';
    
    if (empty($alert_id)) {
        echo json_encode(['success' => false, 'message' => 'Alert ID required']);
        exit;
    }
    
    $alertsCollection = $db->alerts;
    $messagesCollection = $db->messages;
    
    // Get alert details
    $alert = $alertsCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($alert_id)]);
    
    if (!$alert) {
        echo json_encode(['success' => false, 'message' => 'Alert not found']);
        exit;
    }
    
    // Create message from alert
    $messageDoc = [
        'sender_id' => $alert['sender_id'] ?? 'system',
        'sender_name' => $alert['sender_name'] ?? 'System',
        'sender_role' => $alert['sender_role'] ?? 'System',
        'recipient_id' => $_SESSION['user_id'],
        'recipient_name' => $_SESSION['username'],
        'recipient_role' => 'Admin',
        'subject' => '🚨 Alert: ' . ($alert['subject'] ?? 'Alert'),
        'message' => "Alert Type: {$alert['alert_type']}\n\n{$alert['message']}\n\nBus: {$alert['bus_number']}\nLocation: {$alert['location']}",
        'read' => false,
        'from_alert' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'sent_at' => date('Y-m-d H:i:s')
    ];
    
    $messagesCollection->insertOne($messageDoc);
    
    // Delete alert
    $alertsCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($alert_id)]);
    
    echo json_encode(['success' => true, 'message' => 'Alert moved to inbox']);
    
} catch (Exception $e) {
    error_log("Mark alert seen error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to process alert']);
}
?>