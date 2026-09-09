<?php
// update_student_route.php - Updates student's route assignment
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in as student
    if (!isLoggedIn() || !hasRole('Student')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $route_id = $_POST['route_id'] ?? '';
    
    if (empty($route_id)) {
        echo json_encode(['success' => false, 'message' => 'Please select a route']);
        exit;
    }
    
    // Verify route exists
    $route = $routesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($route_id)]);
    if (!$route) {
        echo json_encode(['success' => false, 'message' => 'Invalid route selected']);
        exit;
    }
    
    // Update user's route
    $result = $usersCollection->updateOne(
        ['username' => $_SESSION['username']],
        ['$set' => [
            'routeId' => $route_id,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Route updated successfully',
            'route_name' => $route['route_name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update route']);
    }
    
} catch (Exception $e) {
    error_log("Error updating student route: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>