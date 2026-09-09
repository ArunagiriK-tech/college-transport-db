<?php
// get_movement_log.php - Fetches today's movement log
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is security
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $movementLogCollection = $db->movement_log;
    
    // Get today's date
    $today = date('Y-m-d');
    
    // Find today's movements, sorted by time descending
    $cursor = $movementLogCollection->find(
        ['movement_date' => $today],
        ['sort' => ['movement_time' => -1]]
    );
    
    $movements = [];
    foreach ($cursor as $document) {
        $movements[] = [
            '_id' => (string)$document['_id'],
            'bus_number' => $document['bus_number'] ?? 'Unknown',
            'movement_type' => $document['movement_type'] ?? 'Unknown',
            'movement_time' => $document['movement_time'] ?? 'N/A',
            'driver_verified' => $document['driver_verified'] ?? 'No',
            'logged_by' => $document['logged_by'] ?? 'Unknown',
            'remarks' => $document['remarks'] ?? ''
        ];
    }
    
    echo json_encode($movements);
    
} catch (Exception $e) {
    error_log("Error fetching movement log: " . $e->getMessage());
    echo json_encode([]);
}
?><?php
// get_movement_log.php - Fetches today's movement log
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Check if user is security
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $movementLogCollection = $db->movement_log;
    
    // Get today's date
    $today = date('Y-m-d');
    
    // Find today's movements, sorted by time descending
    $cursor = $movementLogCollection->find(
        ['movement_date' => $today],
        ['sort' => ['movement_time' => -1]]
    );
    
    $movements = [];
    foreach ($cursor as $document) {
        $movements[] = [
            '_id' => (string)$document['_id'],
            'bus_number' => $document['bus_number'] ?? 'Unknown',
            'movement_type' => $document['movement_type'] ?? 'Unknown',
            'movement_time' => $document['movement_time'] ?? 'N/A',
            'driver_verified' => $document['driver_verified'] ?? 'No',
            'logged_by' => $document['logged_by'] ?? 'Unknown',
            'remarks' => $document['remarks'] ?? ''
        ];
    }
    
    echo json_encode($movements);
    
} catch (Exception $e) {
    error_log("Error fetching movement log: " . $e->getMessage());
    echo json_encode([]);
}
?>