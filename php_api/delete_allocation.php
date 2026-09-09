<?php
// delete_allocation.php - Deletes an allocation
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No allocation ID provided']);
        exit;
    }
    
    // Get allocation details before deleting
    $allocation = $allocationsCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if (!$allocation) {
        echo json_encode(['success' => false, 'message' => 'Allocation not found']);
        exit;
    }
    
    // Delete the allocation
    $result = $allocationsCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        // Clear bus assignment from in-charge
        if (isset($allocation['incharge_id'])) {
            $usersCollection->updateOne(
                ['_id' => $allocation['incharge_id']],
                ['$unset' => ['busNumber' => '']]
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Allocation deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete allocation']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting allocation: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete allocation']);
}
?>