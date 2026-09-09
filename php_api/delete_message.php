<?php
// ============ php_api/delete_message.php ============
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
    
    // Delete message (only if user is sender or recipient)
    $result = $messagesCollection->deleteOne([
        '_id' => new MongoDB\BSON\ObjectId($message_id),
        '$or' => [
            ['sender_id' => $_SESSION['user_id']],
            ['recipient_id' => $_SESSION['user_id']]
        ]
    ]);
    
    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Message deleted']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Message not found or unauthorized']);
    }
} catch (Exception $e) {
    error_log("Delete message error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete message']);
}
?>

<?php