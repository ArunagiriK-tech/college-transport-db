<?php
// get_alerts.php - Get all alerts for admin
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $status = $_GET['status'] ?? 'all'; // all, Active, Resolved
    
    $alertsCollection = $db->alerts;
    
    $query = [];
    if ($status !== 'all') {
        $query['status'] = $status;
    }
    
    $cursor = $alertsCollection->find(
        $query,
        ['sort' => ['created_at' => -1], 'limit' => 100]
    );
    
    $alerts = [];
    foreach ($cursor as $alert) {
        $alerts[] = [
            '_id' => (string)$alert['_id'],
            'alert_type' => $alert['alert_type'] ?? 'Unknown',
            'subject' => $alert['subject'] ?? '',
            'message' => $alert['message'] ?? '',
            'bus_number' => $alert['bus_number'] ?? 'N/A',
            'location' => $alert['location'] ?? 'N/A',
            'sender_name' => $alert['sender_name'] ?? 'Unknown',
            'sender_role' => $alert['sender_role'] ?? 'Unknown',
            'status' => $alert['status'] ?? 'Active',
            'sent_at' => $alert['sent_at'] ?? 'N/A'
        ];
    }
    
    echo json_encode($alerts);
    
} catch (Exception $e) {
    error_log("Get alerts error: " . $e->getMessage());
    echo json_encode([]);
}
?>