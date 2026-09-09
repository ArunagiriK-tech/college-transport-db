<?php
// get_routes.php - Fetches all routes from database
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Find all routes and sort by route_name
    $cursor = $routesCollection->find([], ['sort' => ['route_name' => 1]]);
    
    $routes = [];
    foreach ($cursor as $document) {
        // Convert ObjectId to string for JavaScript
        $document['_id'] = (string)$document['_id'];
        
        // Ensure all fields exist with defaults
        $document['route_name'] = $document['route_name'] ?? 'Unknown';
        $document['area_coverage'] = $document['area_coverage'] ?? 'N/A';
        $document['student_count'] = $document['student_count'] ?? 0;
        
        $routes[] = $document;
    }
    
    echo json_encode($routes);
    
} catch (Exception $e) {
    error_log("Error fetching routes: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch routes']);
}
?>