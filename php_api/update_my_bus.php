// ============================================
// FILE 3: php_api/update_my_bus.php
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
    
    $capacity = intval($_POST['capacity'] ?? 0);
    $model = trim($_POST['model'] ?? '');
    $registration = trim($_POST['registration'] ?? '');
    
    if ($capacity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid capacity']);
        exit;
    }
    
    $result = $busesCollection->updateOne(
        ['bus_number' => $busNumber],
        ['$set' => [
            'capacity' => $capacity,
            'model' => $model,
            'registration' => $registration,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bus updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made or bus not found']);
    }
} catch (Exception $e) {
    error_log("Update my bus error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>