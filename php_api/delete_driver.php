<?php
// delete_driver.php - Deletes a driver from the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No driver ID provided']);
        exit;
    }
    
    // Check if driver is allocated before deleting
    $allocation = $allocationsCollection->findOne(['driver_id' => new MongoDB\BSON\ObjectId($id)]);
    if ($allocation) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete driver. Currently allocated to a bus. Remove allocation first.'
        ]);
        exit;
    }
    
    // Delete the driver
    $result = $driversCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Driver deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Driver not found']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting driver: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete driver']);
}
?>