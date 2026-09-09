<?php
// get_notifications.php - Fetches all notifications
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Find unread notifications, sorted by most recent first
    $cursor = $notificationsCollection->find(
        ['read' => ['$ne' => true]], // Only unread notifications
        [
            'sort' => ['created_at' => -1],
            'limit' => 50
        ]
    );
    
    $notifications = [];
    foreach ($cursor as $doc) {
        $timestamp = 'Just now';
        
        // Format timestamp
        if (isset($doc['created_at']) && $doc['created_at'] instanceof MongoDB\BSON\UTCDateTime) {
            $timestamp = $doc['created_at']->toDateTime()->format('Y-m-d H:i:s');
        } elseif (isset($doc['timestamp'])) {
            if ($doc['timestamp'] instanceof MongoDB\BSON\UTCDateTime) {
                $timestamp = $doc['timestamp']->toDateTime()->format('Y-m-d H:i:s');
            } else {
                $timestamp = $doc['timestamp'];
            }
        }
        
        $notifications[] = [
            '_id' => (string)$doc['_id'],
            'message' => $doc['message'] ?? 'No message',
            'type' => $doc['type'] ?? 'general',
            'timestamp' => $timestamp,
            'read' => $doc['read'] ?? false
        ];
    }
    
    echo json_encode($notifications);
    
} catch (Exception $e) {
    error_log("Error fetching notifications: " . $e->getMessage());
    echo json_encode([]);
}
?>