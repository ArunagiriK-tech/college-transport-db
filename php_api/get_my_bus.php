// ============================================
// FILE 2: php_api/get_my_bus.php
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
    
    $bus = $busesCollection->findOne(['bus_number' => $busNumber]);
    
    if (!$bus) {
        echo json_encode(['success' => false, 'message' => 'Bus not found in database']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'bus' => [
            '_id' => (string)$bus['_id'],
            'bus_number' => $bus['bus_number'],
            'capacity' => $bus['capacity'] ?? 0,
            'model' => $bus['model'] ?? '',
            'registration' => $bus['registration'] ?? '',
            'status' => $bus['status'] ?? 'Active',
            'last_service_date' => isset($bus['last_service_date']) ? $bus['last_service_date'] : ''
        ]
    ]);
} catch (Exception $e) {
    error_log("Get my bus error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>