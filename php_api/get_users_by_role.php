// ============================================
// FILE 10: php_api/get_users_by_role.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        echo json_encode([]);
        exit;
    }
    
    $role = $_GET['role'] ?? '';
    
    if (empty($role)) {
        echo json_encode([]);
        exit;
    }
    
    $cursor = $usersCollection->find(
        ['user_role' => $role],
        ['limit' => 100]
    );
    
    $users = [];
    foreach ($cursor as $user) {
        $users[] = [
            '_id' => (string)$user['_id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'] ?? $user['username']
        ];
    }
    
    echo json_encode($users);
} catch (Exception $e) {
    error_log("Get users by role error: " . $e->getMessage());
    echo json_encode([]);
}
?>