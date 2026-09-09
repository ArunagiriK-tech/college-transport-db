<?php
// update_route.php - Updates an existing route record
require_once '../config.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? '';
    $route_name = sanitize($_POST['route_name'] ?? '');
    $area_coverage = sanitize($_POST['area_coverage'] ?? '');
    $student_count = (int)($_POST['student_count'] ?? 0);
    
    // Validation
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'Route ID is required']);
        exit;
    }
    
    if (empty($route_name) || empty($area_coverage)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    if ($student_count < 0) {
        echo json_encode(['success' => false, 'message' => 'Student count cannot be negative']);
        exit;
    }
    
    // Check if new route name conflicts with existing route
    $existing = $routesCollection->findOne([
        'route_name' => $route_name,
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Route name already exists']);
        exit;
    }
    
    // Update route
    $result = $routesCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => [
            'route_name' => $route_name,
            'area_coverage' => $area_coverage,
            'student_count' => $student_count,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Route updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or route not found']);
    }
    
} catch (Exception $e) {
    error_log("Error updating route: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update route']);
}
?>