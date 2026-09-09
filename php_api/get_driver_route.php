// ============================================
// FILE 3: php_api/get_driver_route.php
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
    
    $route = $routesCollection->findOne(['bus_number' => $busNumber]);
    
    if (!$route) {
        echo json_encode(['success' => false, 'message' => 'No route assigned']);
        exit;
    }
    
    // Parse area coverage into stops
    $areaCoverage = $route['area_coverage'] ?? '';
    $stops = array_filter(array_map('trim', explode("\n", $areaCoverage)));
    
    echo json_encode([
        'success' => true,
        'route' => [
            'route_name' => $route['route_name'],
            'student_count' => $route['student_count'] ?? 0,
            'stops' => $stops
        ]
    ]);
} catch (Exception $e) {
    error_log("Get driver route error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
