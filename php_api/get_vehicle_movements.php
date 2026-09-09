<?php
// get_vehicle_movements.php - Get vehicle movement logs
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $date = $_GET['date'] ?? date('Y-m-d');
    $bus_id = $_GET['bus_id'] ?? '';
    
    $movementLogCollection = $db->vehicle_movements;
    
    $query = ['movement_date' => $date];
    if (!empty($bus_id)) {
        $query['bus_id'] = new MongoDB\BSON\ObjectId($bus_id);
    }
    
    $cursor = $movementLogCollection->find(
        $query,
        ['sort' => ['movement_time' => -1]]
    );
    
    $movements = [];
    foreach ($cursor as $movement) {
        $movements[] = [
            '_id' => (string)$movement['_id'],
            'bus_number' => $movement['bus_number'] ?? 'Unknown',
            'movement_type' => $movement['movement_type'] ?? 'Unknown',
            'movement_time' => $movement['movement_time'] ?? 'N/A',
            'driver_verified' => $movement['driver_verified'] ?? 'No',
            'km_reading' => $movement['km_reading'] ?? 0,
            'km_traveled' => $movement['km_traveled'] ?? 0,
            'fuel_level' => $movement['fuel_level'] ?? 'N/A',
            'remarks' => $movement['remarks'] ?? '',
            'logged_by' => $movement['logged_by'] ?? 'Unknown'
        ];
    }
    
    echo json_encode($movements);
    
} catch (Exception $e) {
    error_log("Get vehicle movements error: " . $e->getMessage());
    echo json_encode([]);
}
?>