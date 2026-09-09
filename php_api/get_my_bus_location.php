// ============================================
// FILE 9: php_api/get_my_bus_location.php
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
    
    // Get latest GPS location for this bus
    $location = $locationsCollection->findOne(
        ['bus_number' => $busNumber],
        ['sort' => ['timestamp' => -1]]
    );
    
    if (!$location) {
        echo json_encode(['success' => false, 'message' => 'No GPS data available for your bus']);
        exit;
    }
    
    $timestamp = $location['timestamp'];
    if ($timestamp instanceof MongoDB\BSON\UTCDateTime) {
        $timestampStr = $timestamp->toDateTime()->format('Y-m-d H:i:s');
    } else {
        $timestampStr = 'Unknown';
    }
    
    echo json_encode([
        'success' => true,
        'location' => [
            'latitude' => floatval($location['latitude'] ?? $location['lat'] ?? 0),
            'longitude' => floatval($location['longitude'] ?? $location['lng'] ?? 0),
            'timestamp' => $timestampStr,
            'bus_number' => $busNumber
        ]
    ]);
} catch (Exception $e) {
    error_log("Get my bus location error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
