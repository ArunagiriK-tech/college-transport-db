<?php
// ============ php_api/get_messages.php (UPDATED with sent messages) ============
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $type = $_GET['type'] ?? 'inbox'; // inbox or sent
    $messagesCollection = $db->messages;
    
    if ($type === 'sent') {
        // Get sent messages
        $cursor = $messagesCollection->find(
            ['sender_id' => $_SESSION['user_id']],
            ['sort' => ['created_at' => -1], 'limit' => 50]
        );
    } else {
        // Get inbox messages
        $cursor = $messagesCollection->find(
            ['recipient_id' => $_SESSION['user_id']],
            ['sort' => ['created_at' => -1], 'limit' => 50]
        );
    }
    
    $messages = [];
    foreach ($cursor as $msg) {
        $messages[] = [
            '_id' => (string)$msg['_id'],
            'sender_name' => $msg['sender_name'] ?? 'Unknown',
            'sender_role' => $msg['sender_role'] ?? 'Unknown',
            'recipient_name' => $msg['recipient_name'] ?? 'Unknown',
            'recipient_role' => $msg['recipient_role'] ?? 'Unknown',
            'subject' => $msg['subject'] ?? 'No Subject',
            'message' => $msg['message'] ?? '',
            'read' => $msg['read'] ?? false,
            'sent_at' => $msg['sent_at'] ?? 'N/A'
        ];
    }
    
    echo json_encode($messages);
    
} catch (Exception $e) {
    error_log("Get messages error: " . $e->getMessage());
    echo json_encode([]);
}
?>