<?php
// mark_message_read.php - Mark message as read
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $message_id = $_POST['id'] ?? '';
    
    if (empty($message_id)) {
        echo json_encode(['success' => false, 'message' => 'Message ID required']);
        exit;
    }
    
    $messagesCollection = $db->messages;
    
    $result = $messagesCollection->updateOne(
        [
            '_id' => new MongoDB\BSON\ObjectId($message_id),
            'recipient_id' => $_SESSION['user_id']
        ],
        ['$set' => ['read' => true, 'read_at' => new MongoDB\BSON\UTCDateTime()]]
    );
    
    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Message not found']);
    }
    
} catch (Exception $e) {
    error_log("Mark message read error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to mark as read']);
}
?>