<?php
// add_bus.php - Adds a new bus to the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $last_service_date = sanitize($_POST['last_service_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Available');
    
    // Validation
    if (empty($bus_number)) {
        echo json_encode(['success' => false, 'message' => 'Bus number is required']);
        exit;
    }
    
    if ($capacity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Valid capacity is required']);
        exit;
    }
    
    if (empty($last_service_date)) {
        echo json_encode(['success' => false, 'message' => 'Last service date is required']);
        exit;
    }
    
    // Check if bus number already exists
    $existing = $busesCollection->findOne(['bus_number' => $bus_number]);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Bus number already exists']);
        exit;
    }
    
    // Insert new bus
    $result = $busesCollection->insertOne([
        'bus_number' => strtoupper($bus_number),
        'capacity' => $capacity,
        'status' => $status,
        'last_service_date' => $last_service_date,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    
    if ($result->getInsertedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add bus']);
    }
    
} catch (Exception $e) {
    error_log("Error adding bus: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>