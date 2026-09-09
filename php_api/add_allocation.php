<?php
// add_allocation.php - Creates a new allocation
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Authorization check
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }
    
    $bus_id = $_POST['bus_id'] ?? '';
    $driver_id = $_POST['driver_id'] ?? '';
    $route_id = $_POST['route_id'] ?? '';
    $incharge_id = $_POST['incharge_id'] ?? '';
    
    // Validation
    if (empty($bus_id) || empty($driver_id) || empty($route_id) || empty($incharge_id)) {
        echo json_encode(['success' => false, 'message' => 'All fields including in-charge are required']);
        exit;
    }
    
    // Check if bus is already allocated
    $existingBus = $allocationsCollection->findOne(['bus_id' => new MongoDB\BSON\ObjectId($bus_id)]);
    if ($existingBus) {
        echo json_encode(['success' => false, 'message' => 'This bus is already allocated']);
        exit;
    }
    
    // Check if driver is already allocated
    $existingDriver = $allocationsCollection->findOne(['driver_id' => new MongoDB\BSON\ObjectId($driver_id)]);
    if ($existingDriver) {
        echo json_encode(['success' => false, 'message' => 'This driver is already allocated']);
        exit;
    }
    
    // Get bus and route details for capacity check
    $bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus_id)]);
    $route = $routesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($route_id)]);
    
    if (!$bus || !$route) {
        echo json_encode(['success' => false, 'message' => 'Invalid bus or route']);
        exit;
    }
    
    // Insert allocation
    $result = $allocationsCollection->insertOne([
        'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
        'driver_id' => new MongoDB\BSON\ObjectId($driver_id),
        'route_id' => new MongoDB\BSON\ObjectId($route_id),
        'incharge_id' => new MongoDB\BSON\ObjectId($incharge_id),
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    
    if ($result->getInsertedCount() > 0) {
        // Update in-charge with bus assignment
        $usersCollection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($incharge_id)],
            ['$set' => ['busNumber' => $bus['bus_number']]]
        );
        
        // Check capacity and create notification if overloaded
        if (isset($route['student_count']) && isset($bus['capacity'])) {
            if ($route['student_count'] > $bus['capacity']) {
                $notificationsCollection->insertOne([
                    'message' => "⚠️ Bus {$bus['bus_number']} overloaded: {$route['student_count']} students allocated but capacity is only {$bus['capacity']}",
                    'type' => 'capacity_warning',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'read' => false,
                    'created_at' => new MongoDB\BSON\UTCDateTime()
                ]);
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Allocation created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create allocation']);
    }
    
} catch (Exception $e) {
    error_log("Error creating allocation: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>