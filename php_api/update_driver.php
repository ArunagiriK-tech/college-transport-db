<?php
// update_driver.php - Updates an existing driver record
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $license_details = sanitize($_POST['license_details'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Available');
    
    // Validation
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'Driver ID is required']);
        exit;
    }
    
    if (empty($name) || empty($license_details)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    // Check if new license number conflicts with existing driver
    $existing = $driversCollection->findOne([
        'license_details' => $license_details,
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'License number already exists']);
        exit;
    }
    
    // Update driver
    $result = $driversCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => [
            'name' => $name,
            'license_details' => strtoupper($license_details),
            'status' => $status,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Driver updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or driver not found']);
    }
    
} catch (Exception $e) {
    error_log("Error updating driver: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update driver']);
}
?>