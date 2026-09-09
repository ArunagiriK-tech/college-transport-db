<?php
// log_movement.php - Logs bus entry/exit movements
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is security
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $bus_id = $_POST['bus_id'] ?? '';
    $movement_type = sanitize($_POST['movement_type'] ?? '');
    $movement_time = sanitize($_POST['movement_time'] ?? '');
    $driver_verified = sanitize($_POST['driver_verified'] ?? 'Yes');
    $remarks = sanitize($_POST['remarks'] ?? '');
    $logged_by = sanitize($_POST['logged_by'] ?? $_SESSION['username']);
    $logged_date = sanitize($_POST['logged_date'] ?? date('Y-m-d'));
    
    // Validation
    if (empty($bus_id) || empty($movement_type) || empty($movement_time)) {
        echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
        exit;
    }
    
    // Get bus details
    $bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus_id)]);
    if (!$bus) {
        echo json_encode(['success' => false, 'message' => 'Bus not found']);
        exit;
    }
    
    // Create movement log collection if it doesn't exist
    $movementLogCollection = $db->movement_log;
    
    // Insert movement log
    $result = $movementLogCollection->insertOne([
        'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
        'bus_number' => $bus['bus_number'],
        'movement_type' => $movement_type,
        'movement_time' => $movement_time,
        'movement_date' => $logged_date,
        'driver_verified' => $driver_verified,
        'remarks' => $remarks,
        'logged_by' => $logged_by,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    
    if ($result->getInsertedCount() > 0) {
        // Update bus status based on movement
        if ($movement_type === 'Entry') {
            $busesCollection->updateOne(
                ['_id' => $bus['_id']],
                ['$set' => ['status' => 'Available']]
            );
        } elseif ($movement_type === 'Exit') {
            $busesCollection->updateOne(
                ['_id' => $bus['_id']],
                ['$set' => ['status' => 'On Duty']]
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Movement logged successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log movement']);
    }
    
} catch (Exception $e) {
    error_log("Error logging movement: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>