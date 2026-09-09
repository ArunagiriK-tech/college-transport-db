<?php
// delete_incharge.php - Removes in-charge assignment
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Authorization check
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No in-charge ID provided']);
        exit;
    }
    
    // Get in-charge details before deleting
    $incharge = $inchargesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if (!$incharge) {
        echo json_encode(['success' => false, 'message' => 'In-charge not found']);
        exit;
    }
    
    // Check if in-charge is allocated to any bus
    $allocation = $allocationsCollection->findOne(['incharge_id' => $incharge['user_id']]);
    if ($allocation) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot remove in-charge. Currently allocated to a bus. Remove allocation first.'
        ]);
        exit;
    }
    
    // Delete in-charge record
    $result = $inchargesCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        // Revert user role back to default (or keep as Transport In-charge but unassigned)
        // Option 1: Keep as Transport In-charge but remove department
        $usersCollection->updateOne(
            ['_id' => $incharge['user_id']],
            ['$unset' => ['department' => '', 'busNumber' => '']]
        );
        
        // Option 2: Change role back to a default role (uncomment if needed)
        // $usersCollection->updateOne(
        //     ['_id' => $incharge['user_id']],
        //     ['$set' => ['user_role' => 'User']]
        // );
        
        echo json_encode(['success' => true, 'message' => 'In-charge removed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove in-charge']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting in-charge: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to remove in-charge']);
}
?>