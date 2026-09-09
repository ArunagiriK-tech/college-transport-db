<?php
// add_route.php - Adds a new route to the database
require_once '../config.php';

header('Content-Type: application/json');

try {
    $route_name = sanitize($_POST['route_name'] ?? '');
    $area_coverage = sanitize($_POST['area_coverage'] ?? '');
    $student_count = (int)($_POST['student_count'] ?? 0);
    
    // Validation
    if (empty($route_name)) {
        echo json_encode(['success' => false, 'message' => 'Route name is required']);
        exit;
    }
    
    if (empty($area_coverage)) {
        echo json_encode(['success' => false, 'message' => 'Area coverage is required']);
        exit;
    }
    
    if ($student_count < 0) {
        echo json_encode(['success' => false, 'message' => 'Student count cannot be negative']);
        exit;
    }
    
    // Check if route name already exists
    $existing = $routesCollection->findOne(['route_name' => $route_name]);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Route name already exists']);
        exit;
    }
    
    // Insert new route
    $result = $routesCollection->insertOne([
        'route_name' => $route_name,
        'area_coverage' => $area_coverage,
        'student_count' => $student_count,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    
    if ($result->getInsertedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Route added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add route']);
    }
    
} catch (Exception $e) {
    error_log("Error adding route: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>