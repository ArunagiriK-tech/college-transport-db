<?php
// create_notification.php - Creates a custom notification
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Authorization check
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $message = sanitize($_POST['message'] ?? '');
    $type = sanitize($_POST['type'] ?? 'general');
    
    if (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message is required']);
        exit;
    }
    
    // Insert notification
    $result = $notificationsCollection->insertOne([
        'type' => $type,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s'),
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'read' => false,
        'created_by' => $_SESSION['username']
    ]);
    
    if ($result->getInsertedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create notification']);
    }
    
} catch (Exception $e) {
    error_log("Error creating notification: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to create notification']);
}
?>