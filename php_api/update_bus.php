<?php
// update_bus.php - Updates an existing bus record
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    $last_service_date = sanitize($_POST['last_service_date'] ?? '');
    
    // Validation
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'Bus ID is required']);
        exit;
    }
    
    if (empty($bus_number) || $capacity <= 0 || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    // Check if new bus number conflicts with existing bus
    $existing = $busesCollection->findOne([
        'bus_number' => $bus_number,
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Bus number already exists']);
        exit;
    }
    
    // Update bus
    $updateData = [
        'bus_number' => strtoupper($bus_number),
        'capacity' => $capacity,
        'status' => $status,
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ];
    
    // Only update service date if provided
    if (!empty($last_service_date)) {
        $updateData['last_service_date'] = $last_service_date;
    }
    
    $result = $busesCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => $updateData]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or bus not found']);
    }
    
} catch (Exception $e) {
    error_log("Error updating bus: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update bus']);
}
?>