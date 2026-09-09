<?php
// get_profile.php - Get current user profile
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    $profile = [
        '_id' => (string)$user['_id'],
        'username' => $user['username'],
        'phone' => $user['phone'],
        'user_role' => $user['user_role'],
        'status' => $user['status'] ?? 'active',
        'department' => $user['department'] ?? null,
        'busNumber' => $user['busNumber'] ?? null,
        'licenseNumber' => $user['licenseNumber'] ?? null,
        'studentId' => $user['studentId'] ?? null,
        'routeId' => $user['routeId'] ?? null,
        'created_at' => isset($user['created_at']) ? 
            $user['created_at']->toDateTime()->format('Y-m-d H:i:s') : 'N/A'
    ];
    
    echo json_encode(['success' => true, 'profile' => $profile]);
    
} catch (Exception $e) {
    error_log("Get profile error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load profile']);
}
?>