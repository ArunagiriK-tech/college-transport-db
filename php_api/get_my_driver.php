// ============================================
// FILE 4: php_api/get_my_driver.php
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
    
    // Find driver assigned to this bus
    $driver = $usersCollection->findOne([
        'user_role' => 'Driver',
        'busNumber' => $busNumber
    ]);
    
    if (!$driver) {
        echo json_encode(['success' => false, 'message' => 'No driver assigned to your bus']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'driver' => [
            '_id' => (string)$driver['_id'],
            'username' => $driver['username'],
            'full_name' => $driver['full_name'] ?? $driver['username'],
            'email' => $driver['email'] ?? '',
            'phone_number' => $driver['phone_number'] ?? '',
            'license_number' => $driver['license_number'] ?? '',
            'experience' => $driver['experience'] ?? ''
        ]
    ]);
} catch (Exception $e) {
    error_log("Get my driver error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>