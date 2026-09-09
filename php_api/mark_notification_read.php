<?php
// mark_notification_read.php - Marks a notification as read (or deletes it)
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No notification ID provided']);
        exit;
    }
    
    // Option 1: Mark as read (uncomment if you want to keep notifications)
    // $result = $notificationsCollection->updateOne(
    //     ['_id' => new MongoDB\BSON\ObjectId($id)],
    //     ['$set' => ['read' => true, 'read_at' => new MongoDB\BSON\UTCDateTime()]]
    // );
    
    // Option 2: Delete notification (current implementation)
    $result = $notificationsCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification dismissed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found']);
    }
    
} catch (Exception $e) {
    error_log("Error marking notification: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to dismiss notification']);
}
?>