<?php
// get_drivers.php - Fetches all drivers from database
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Find all drivers and sort by name
    $cursor = $driversCollection->find([], ['sort' => ['name' => 1]]);
    
    $drivers = [];
    foreach ($cursor as $document) {
        // Convert ObjectId to string for JavaScript
        $document['_id'] = (string)$document['_id'];
        
        // Ensure all fields exist with defaults
        $document['name'] = $document['name'] ?? 'Unknown';
        $document['license_details'] = $document['license_details'] ?? 'N/A';
        $document['status'] = $document['status'] ?? 'Available';
        
        $drivers[] = $document;
    }
    
    echo json_encode($drivers);
    
} catch (Exception $e) {
    error_log("Error fetching drivers: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch drivers']);
}
?>