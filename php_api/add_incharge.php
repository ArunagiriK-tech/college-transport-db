<?php
// ============ php_api/add_incharge.php (UPDATED - assign bus to incharge) ============
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_POST['user_id'] ?? '';
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    
    if (empty($user_id) || empty($bus_number)) {
        echo json_encode(['success' => false, 'message' => 'User and bus are required']);
        exit;
    }
    
    // Verify user exists and is Transport In-charge
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    if ($user['user_role'] !== 'Transport In-charge') {
        echo json_encode(['success' => false, 'message' => 'User must be Transport In-charge']);
        exit;
    }
    
    // Check if bus exists
    $bus = $busesCollection->findOne(['bus_number' => $bus_number]);
    
    if (!$bus) {
        echo json_encode(['success' => false, 'message' => 'Bus not found']);
        exit;
    }
    
    // Update user with bus assignment
    $result = $usersCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($user_id)],
        ['$set' => [
            'busNumber' => $bus_number,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus assigned to in-charge successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to assign bus']);
    }
    
} catch (Exception $e) {
    error_log("Add incharge error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error assigning bus']);
}
?>
