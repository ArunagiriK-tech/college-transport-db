<?php
// update_allocation.php - Updates an existing allocation
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    $bus_id = $_POST['bus_id'] ?? '';
    $driver_id = $_POST['driver_id'] ?? '';
    $route_id = $_POST['route_id'] ?? '';
    $incharge_id = $_POST['incharge_id'] ?? '';
    
    // Validation
    if (empty($id) || empty($bus_id) || empty($driver_id) || empty($route_id)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    // Check if bus is allocated to another allocation
    $existingBus = $allocationsCollection->findOne([
        'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);
    if ($existingBus) {
        echo json_encode(['success' => false, 'message' => 'This bus is already allocated elsewhere']);
        exit;
    }
    
    // Check if driver is allocated to another allocation
    $existingDriver = $allocationsCollection->findOne([
        'driver_id' => new MongoDB\BSON\ObjectId($driver_id),
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);
    if ($existingDriver) {
        echo json_encode(['success' => false, 'message' => 'This driver is already allocated elsewhere']);
        exit;
    }
    
    // Update data
    $updateData = [
        'bus_id' => new MongoDB\BSON\ObjectId($bus_id),
        'driver_id' => new MongoDB\BSON\ObjectId($driver_id),
        'route_id' => new MongoDB\BSON\ObjectId($route_id),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ];
    
    // Add incharge if provided
    if (!empty($incharge_id)) {
        $updateData['incharge_id'] = new MongoDB\BSON\ObjectId($incharge_id);
    }
    
    // Update allocation
    $result = $allocationsCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => $updateData]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Allocation updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or allocation not found']);
    }
    
} catch (Exception $e) {
    error_log("Error updating allocation: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update allocation']);
}
?>