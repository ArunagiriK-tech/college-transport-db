// ============================================
// FILE 5: php_api/update_my_driver.php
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
    
    $driver = $usersCollection->findOne([
        'user_role' => 'Driver',
        'busNumber' => $busNumber
    ]);
    
    if (!$driver) {
        echo json_encode(['success' => false, 'message' => 'No driver found']);
        exit;
    }
    
    $license = trim($_POST['license'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    $result = $usersCollection->updateOne(
        ['_id' => $driver['_id']],
        ['$set' => [
            'license_number' => $license,
            'experience' => $experience,
            'phone_number' => $phone,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Driver updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made']);
    }
} catch (Exception $e) {
    error_log("Update my driver error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
