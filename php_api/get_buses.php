<?php
// get_buses.php - Fetches all buses from database
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Find all buses and sort by bus_number
    $cursor = $busesCollection->find([], ['sort' => ['bus_number' => 1]]);
    
    $buses = [];
    foreach ($cursor as $document) {
        // Convert ObjectId to string for JavaScript
        $document['_id'] = (string)$document['_id'];
        
        // Ensure all fields exist with defaults
        $document['bus_number'] = $document['bus_number'] ?? 'Unknown';
        $document['capacity'] = $document['capacity'] ?? 0;
        $document['status'] = $document['status'] ?? 'Available';
        $document['last_service_date'] = $document['last_service_date'] ?? date('Y-m-d');
        
        $buses[] = $document;
    }
    
    echo json_encode($buses);
    
} catch (Exception $e) {
    error_log("Error fetching buses: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch buses']);
}
?>