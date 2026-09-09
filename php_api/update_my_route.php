// ============================================
// FILE 7: php_api/update_my_route.php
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
    
    $distance = trim($_POST['distance'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    
    $result = $routesCollection->updateOne(
        ['bus_number' => $busNumber],
        ['$set' => [
            'distance' => $distance,
            'duration' => $duration,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Route updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or route not found']);
    }
} catch (Exception $e) {
    error_log("Update my route error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>