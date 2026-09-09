// ============================================
// FILE 11: php_api/get_manageable_users.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        echo json_encode([]);
        exit;
    }
    
    $userRole = $_SESSION['user_role'];
    
    if ($userRole === 'Transport In-charge') {
        $user_id = $_SESSION['user_id'];
        $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
        $busNumber = $user['busNumber'] ?? null;
        
        if (!$busNumber) {
            echo json_encode([]);
            exit;
        }
        
        // Get users on the same bus
        $cursor = $usersCollection->find([
            'busNumber' => $busNumber,
            'user_role' => ['$in' => ['Driver', 'Security', 'Student']]
        ]);
    } else {
        echo json_encode([]);
        exit;
    }
    
    $users = [];
    foreach ($cursor as $user) {
        $users[] = [
            '_id' => (string)$user['_id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'] ?? $user['username'],
            'email' => $user['email'] ?? '',
            'phone_number' => $user['phone_number'] ?? '',
            'user_role' => $user['user_role'],
            'status' => $user['status'] ?? 'Active'
        ];
    }
    
    echo json_encode($users);
} catch (Exception $e) {
    error_log("Get manageable users error: " . $e->getMessage());
    echo json_encode([]);
}
?>