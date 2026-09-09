// ============================================
// FILE 1: php_api/get_incharge_stats.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Transport In-charge')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    $busNumber = $user['busNumber'] ?? null;
    
    $totalStudents = 0;
    $totalStops = 0;
    $busStatus = 'Idle';
    
    if ($busNumber) {
        // Count students on this bus
        $totalStudents = $usersCollection->countDocuments([
            'user_role' => 'Student',
            'busNumber' => $busNumber
        ]);
        
        // Get route stops
        $route = $routesCollection->findOne(['bus_number' => $busNumber]);
        if ($route && isset($route['stops'])) {
            $totalStops = is_array($route['stops']) ? count($route['stops']) : 0;
        }
        
        // Get bus status
        $bus = $busesCollection->findOne(['bus_number' => $busNumber]);
        if ($bus) {
            $busStatus = $bus['status'] ?? 'Idle';
        }
    }
    
    echo json_encode([
        'success' => true,
        'total_students' => $totalStudents,
        'total_stops' => $totalStops,
        'bus_status' => $busStatus
    ]);
} catch (Exception $e) {
    error_log("Get incharge stats error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>