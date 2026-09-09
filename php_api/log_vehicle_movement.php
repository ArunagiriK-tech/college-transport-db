<?php
// log_vehicle_movement.php - Enhanced vehicle movement tracking with KM, timings
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $bus_id = $_POST['bus_id'] ?? '';
    $movement_type = sanitize($_POST['movement_type'] ?? ''); // Entry, Exit
    $movement_time = sanitize($_POST['movement_time'] ?? '');
    $driver_verified = sanitize($_POST['driver_verified'] ?? 'Yes');
    $km_reading = (int)($_POST['km_reading'] ?? 0);
    $fuel_level = sanitize($_POST['fuel_level'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? '');
    $logged_by = $_SESSION['username'];
    $logged_date = date('Y-m-d');
    
    if (empty($bus_id) || empty($movement_type) || empty($movement_time)) {
        echo json_encode(['success' => false, 'message' => 'Bus, movement type, and time are required']);
        exit;
    }
    
    $bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus_id)]);
    if (!$bus) {
        echo json_encode(['success' => false, 'message' => 'Bus not found']);
        exit;
    }
    
    $movementLogCollection = $db->vehicle_movements;
    
    // Calculate KM traveled if this is an exit
    $km_traveled = 0;
    if ($movement_type === 'Exit' && $km_reading > 0) {
        // Find last entry for this bus
        $lastEntry = $movementLogCollection->findOne(
            [
                'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
                'movement_type' => 'Entry'
            ],
            ['sort' => ['created_at' => -1]]
        );
        
        if ($lastEntry && isset($lastEntry['km_reading'])) {
            $km_traveled = $km_reading - $lastEntry['km_reading'];
        }
    }
    
    $movementDoc = [
        'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
        'bus_number' => $bus['bus_number'],
        'movement_type' => $movement_type,
        'movement_time' => $movement_time,
        'movement_date' => $logged_date,
        'driver_verified' => $driver_verified,
        'km_reading' => $km_reading,
        'km_traveled' => $km_traveled,
        'fuel_level' => $fuel_level,
        'remarks' => $remarks,
        'logged_by' => $logged_by,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ];
    
    $result = $movementLogCollection->insertOne($movementDoc);
    
    if ($result->getInsertedCount() > 0) {
        // Update bus status
        $newStatus = $movement_type === 'Entry' ? 'Available' : 'On Duty';
        $busesCollection->updateOne(
            ['_id' => $bus['_id']],
            ['$set' => [
                'status' => $newStatus,
                'last_movement' => $movement_type,
                'last_km_reading' => $km_reading
            ]]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Movement logged successfully',
            'km_traveled' => $km_traveled
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log movement']);
    }
    
} catch (Exception $e) {
    error_log("Vehicle movement log error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to log movement']);
}
?>