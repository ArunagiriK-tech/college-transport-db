<?php
// add_driver.php - Adds a new driver to the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $name = sanitize($_POST['name'] ?? '');
    $license_details = sanitize($_POST['license_details'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Available');
    
    // Validation
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Driver name is required']);
        exit;
    }
    
    if (empty($license_details)) {
        echo json_encode(['success' => false, 'message' => 'License details are required']);
        exit;
    }
    
    // Check if license number already exists
    $existing = $driversCollection->findOne(['license_details' => $license_details]);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'License number already exists']);
        exit;
    }
    
    // Insert new driver
    $result = $driversCollection->insertOne([
        'name' => $name,
        'license_details' => strtoupper($license_details),
        'status' => $status,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    
    if ($result->getInsertedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Driver added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add driver']);
    }
    
} catch (Exception $e) {
    error_log("Error adding driver: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>