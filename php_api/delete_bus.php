<?php
// delete_bus.php - Deletes a bus from the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No bus ID provided']);
        exit;
    }
    
    // Check if bus is allocated before deleting
    $allocation = $allocationsCollection->findOne(['bus_id' => new MongoDB\BSON\ObjectId($id)]);
    if ($allocation) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete bus. It is currently allocated. Please remove allocation first.'
        ]);
        exit;
    }
    
    // Delete the bus
    $result = $busesCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bus not found']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting bus: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete bus']);
}
?>