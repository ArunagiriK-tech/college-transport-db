<?php
// ============ php_api/mark_suggestion_read.php ============
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $suggestion_id = $_POST['suggestion_id'] ?? '';
    
    if (empty($suggestion_id)) {
        echo json_encode(['success' => false, 'message' => 'Suggestion ID required']);
        exit;
    }
    
    $suggestionsCollection = $db->suggestions;
    $messagesCollection = $db->messages;
    
    // Get suggestion details
    $suggestion = $suggestionsCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($suggestion_id)]);
    
    if (!$suggestion) {
        echo json_encode(['success' => false, 'message' => 'Suggestion not found']);
        exit;
    }
    
    // Create message from suggestion
    $messageDoc = [
        'sender_id' => $suggestion['student_id'] ?? 'system',
        'sender_name' => $suggestion['student_name'] ?? 'Student',
        'sender_role' => 'Student',
        'recipient_id' => $_SESSION['user_id'],
        'recipient_name' => $_SESSION['username'],
        'recipient_role' => 'Admin',
        'subject' => '💡 Suggestion: ' . ($suggestion['subject'] ?? 'Suggestion'),
        'message' => "Category: {$suggestion['category']}\nPriority: {$suggestion['priority']}\n\n{$suggestion['suggestion']}",
        'read' => false,
        'from_suggestion' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'sent_at' => date('Y-m-d H:i:s')
    ];
    
    $messagesCollection->insertOne($messageDoc);
    
    // Update suggestion status to 'Reviewed'
    $suggestionsCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($suggestion_id)],
        ['$set' => ['status' => 'Reviewed', 'reviewed_at' => new MongoDB\BSON\UTCDateTime()]]
    );
    
    echo json_encode(['success' => true, 'message' => 'Suggestion moved to inbox']);
    
} catch (Exception $e) {
    error_log("Mark suggestion read error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to process suggestion']);
}
?>
