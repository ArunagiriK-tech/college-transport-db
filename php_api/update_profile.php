<?php
// update_profile.php - Update user's own profile (phone optional)
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $username = sanitize($_POST['username'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    if (empty($username)) {
        echo json_encode(['success' => false, 'message' => 'Username is required']);
        exit;
    }
    
    // Get current user
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    $updateData = [
        'username' => $username,
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ];
    
    // Handle phone update (optional)
    if (!empty($phone)) {
        $formattedPhone = formatPhone($phone);
        
        if (!preg_match('/^\+[1-9]\d{1,14}$/', $formattedPhone)) {
            echo json_encode(['success' => false, 'message' => 'Invalid phone format']);
            exit;
        }
        
        // Check if phone is already used by another user
        if (phoneExists($formattedPhone, $user_id)) {
            echo json_encode(['success' => false, 'message' => 'Phone number already in use']);
            exit;
        }
        
        $updateData['phone'] = $formattedPhone;
    } else {
        // Remove phone if empty
        $updateData['phone'] = null;
    }
    
    // If changing password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            echo json_encode(['success' => false, 'message' => 'Current password required']);
            exit;
        }
        
        if (!password_verify($current_password, $user['password_hash'])) {
            echo json_encode(['success' => false, 'message' => 'Current password incorrect']);
            exit;
        }
        
        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters']);
            exit;
        }
        
        $updateData['password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
        $updateData['temp_password'] = false;
    }
    
    $result = $usersCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($user_id)],
        ['$set' => $updateData]
    );
    
    if ($result->getModifiedCount() > 0 || $result->getMatchedCount() > 0) {
        $_SESSION['username'] = $username;
        if (isset($updateData['phone'])) {
            $_SESSION['phone'] = $updateData['phone'];
        }
        
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made']);
    }
    
} catch (Exception $e) {
    error_log("Update profile error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
}
?>