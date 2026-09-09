<?php
// check_all_buses_in_campus.php - Check if all buses are in campus
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Security')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $movementLogCollection = $db->vehicle_movements;
    $today = date('Y-m-d');
    
    // Get all buses
    $allBuses = $busesCollection->find();
    $busStatus = [];
    
    foreach ($allBuses as $bus) {
        $busNumber = $bus['bus_number'];
        
        // Get last movement for this bus today
        $lastMovement = $movementLogCollection->findOne(
            [
                'bus_number' => $busNumber,
                'movement_date' => $today
            ],
            ['sort' => ['created_at' => -1]]
        );
        
        if ($lastMovement) {
            $status = $lastMovement['movement_type'] === 'Entry' ? 'In Campus' : 'Outside';
        } else {
            // Check yesterday's last movement
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $lastMovement = $movementLogCollection->findOne(
                [
                    'bus_number' => $busNumber,
                    'movement_date' => $yesterday
                ],
                ['sort' => ['created_at' => -1]]
            );
            
            $status = ($lastMovement && $lastMovement['movement_type'] === 'Entry') ? 'In Campus' : 'Unknown';
        }
        
        $busStatus[] = [
            'bus_number' => $busNumber,
            'status' => $status,
            'last_movement' => $lastMovement ? $lastMovement['movement_type'] : 'None',
            'last_time' => $lastMovement ? $lastMovement['movement_time'] : 'N/A'
        ];
    }
    
    $inCampus = array_filter($busStatus, fn($b) => $b['status'] === 'In Campus');
    $outside = array_filter($busStatus, fn($b) => $b['status'] === 'Outside');
    $unknown = array_filter($busStatus, fn($b) => $b['status'] === 'Unknown');
    
    echo json_encode([
        'success' => true,
        'total_buses' => count($busStatus),
        'in_campus' => count($inCampus),
        'outside' => count($outside),
        'unknown' => count($unknown),
        'all_in_campus' => count($outside) === 0 && count($unknown) === 0,
        'bus_status' => $busStatus
    ]);
    
} catch (Exception $e) {
    error_log("Check buses error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to check bus status']);
}
?>