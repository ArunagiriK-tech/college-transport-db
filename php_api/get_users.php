<?php
// get_users.php - Fetches all users for dropdown selection
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Authorization check
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    // Find all users sorted by username
    $cursor = $usersCollection->find(
        [],
        ['sort' => ['username' => 1]]
    );
    
    $users = [];
    foreach ($cursor as $document) {
        $users[] = [
            '_id' => (string)$document['_id'],
            'username' => $document['username'],
            'user_role' => $document['user_role'] ?? 'User',
            'department' => $document['department'] ?? null,
            'busNumber' => $document['busNumber'] ?? null
        ];
    }
    
    echo json_encode($users);
    
} catch (Exception $e) {
    error_log("Error fetching users: " . $e->getMessage());
    echo json_encode([]);
}
?>