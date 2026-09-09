<?php
// update_bus_status.php - Allows driver to update bus status
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in as driver
    if (!isLoggedIn() || !hasRole('Driver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $bus_id = $_POST['bus_id'] ?? '';
    $status = sanitize($_POST['status'] ?? '');
    
    if (empty($bus_id) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Bus ID and status are required']);
        exit;
    }
    
    // Valid statuses
    $validStatuses = ['Available', 'On Duty', 'Under Maintenance', 'Breakdown'];
    if (!in_array($status, $validStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    
    // Update bus status
    $result = $busesCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($bus_id)],
        ['$set' => [
            'status' => $status,
            'status_updated_by' => $_SESSION['username'],
            'status_updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        // Create notification for breakdown
        if ($status === 'Breakdown') {
            $bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus_id)]);
            if ($bus) {
                $notificationsCollection->insertOne([
                    'type' => 'breakdown_alert',
                    'message' => "🚨 BREAKDOWN ALERT: Bus {$bus['bus_number']} reported breakdown by driver {$_SESSION['username']}",
                    'timestamp' => date('Y-m-d H:i:s'),
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'read' => false,
                    'bus_id' => $bus['_id']
                ]);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Bus status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
    
} catch (Exception $e) {
    error_log("Error updating bus status: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}
?>