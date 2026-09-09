// ============================================
// FILE 2: php_api/get_driver_assignment.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Driver')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    $busNumber = $user['busNumber'] ?? null;
    
    if (!$busNumber) {
        echo json_encode(['success' => false, 'message' => 'No bus assigned']);
        exit;
    }
    
    // Get bus details
    $bus = $busesCollection->findOne(['bus_number' => $busNumber]);
    
    // Get route details
    $route = $routesCollection->findOne(['bus_number' => $busNumber]);
    
    // Get incharge details
    $incharge = $usersCollection->findOne([
        'user_role' => 'Transport In-charge',
        'busNumber' => $busNumber
    ]);
    
    $assignment = [
        'bus_number' => $busNumber,
        'bus_capacity' => $bus['capacity'] ?? 'N/A',
        'bus_status' => $bus['status'] ?? 'Unknown',
        'last_service' => $bus['last_service_date'] ?? 'N/A',
        'route_name' => $route['route_name'] ?? null,
        'student_count' => $route['student_count'] ?? 0,
        'incharge_name' => $incharge['full_name'] ?? $incharge['username'] ?? null
    ];
    
    echo json_encode([
        'success' => true,
        'assignment' => $assignment
    ]);
} catch (Exception $e) {
    error_log("Get driver assignment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>