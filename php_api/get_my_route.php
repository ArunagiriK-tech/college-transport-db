// ============================================
// FILE 6: php_api/get_my_route.php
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
    
    if (!$busNumber) {
        echo json_encode(['success' => false, 'message' => 'No bus assigned']);
        exit;
    }
    
    $route = $routesCollection->findOne(['bus_number' => $busNumber]);
    
    if (!$route) {
        echo json_encode(['success' => false, 'message' => 'No route assigned to your bus']);
        exit;
    }
    
    $stops = [];
    if (isset($route['stops']) && is_array($route['stops'])) {
        foreach ($route['stops'] as $stop) {
            $stops[] = [
                'name' => $stop['name'] ?? 'Unknown',
                'time' => $stop['time'] ?? 'N/A'
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'route' => [
            '_id' => (string)$route['_id'],
            'route_name' => $route['route_name'] ?? 'Route ' . $busNumber,
            'start_point' => $route['start_point'] ?? 'College',
            'end_point' => $route['end_point'] ?? 'Last Stop',
            'distance' => $route['distance'] ?? '',
            'duration' => $route['duration'] ?? '',
            'stops' => $stops
        ]
    ]);
} catch (Exception $e) {
    error_log("Get my route error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
