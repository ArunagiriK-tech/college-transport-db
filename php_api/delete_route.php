<?php
// delete_route.php - Deletes a route from the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'No route ID provided']);
        exit;
    }
    
    // Check if route is allocated before deleting
    $allocation = $allocationsCollection->findOne(['route_id' => new MongoDB\BSON\ObjectId($id)]);
    if ($allocation) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete route. Currently allocated to a bus. Remove allocation first.'
        ]);
        exit;
    }
    
    // Delete the route
    $result = $routesCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
    
    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Route deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Route not found']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting route: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete route']);
}
?>