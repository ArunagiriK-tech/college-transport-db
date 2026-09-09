// ============================================
// FILE 4: php_api/update_bus_status_driver.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Driver')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $busNumber = trim($_POST['bus_number'] ?? '');
    $status = trim($_POST['status'] ?? '');
    
    if (!$busNumber || !$status) {
        echo json_encode(['success' => false, 'message' => 'Bus number and status are required']);
        exit;
    }
    
    $result = $busesCollection->updateOne(
        ['bus_number' => $busNumber],
        ['$set' => [
            'status' => $status,
            'updated_at' => new MongoDB\BSON\UTCDateTime(),
            'updated_by' => $_SESSION['username']
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        // If breakdown, create notification for admin
        if ($status === 'Breakdown') {
            $notificationsCollection->insertOne([
                'message' => "URGENT: Bus {$busNumber} reported as BREAKDOWN by driver " . $_SESSION['username'],
                'type' => 'breakdown',
                'bus_number' => $busNumber,
                'timestamp' => new MongoDB\BSON\UTCDateTime(),
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
} catch (Exception $e) {
    error_log("Update bus status driver error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>