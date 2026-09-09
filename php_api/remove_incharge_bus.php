<?php
// ============ php_api/remove_incharge_bus.php ============
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_POST['id'] ?? '';
    
    if (empty($user_id)) {
        echo json_encode(['success' => false, 'message' => 'User ID required']);
        exit;
    }
    
    // Remove bus assignment
    $result = $usersCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($user_id)],
        ['$set' => ['busNumber' => null, 'updated_at' => new MongoDB\BSON\UTCDateTime()]]
    );
    
    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus assignment removed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove assignment']);
    }
    
} catch (Exception $e) {
    error_log("Remove incharge bus error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error removing bus assignment']);
}
?>