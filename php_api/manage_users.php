<?php
// manage_users.php - User management for Admin and In-charge
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $action = $_POST['action'] ?? ''; // add, edit, delete, change_password
    $role = $_SESSION['role'];
    
    // Admin can manage all users
    // In-charge can manage students and drivers
    
    if ($action === 'add') {
        $username = sanitize($_POST['username'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $user_role = sanitize($_POST['user_role'] ?? '');
        
        // Validate permissions
        if ($role === 'Admin') {
            $allowed = true;
        } elseif ($role === 'Transport In-charge') {
            $allowed = in_array($user_role, ['Student', 'Driver']);
        } else {
            $allowed = false;
        }
        
        if (!$allowed) {
            echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
            exit;
        }
        
        if (empty($username) || empty($password) || empty($user_role)) {
            echo json_encode(['success' => false, 'message' => 'Username, password and role are required']);
            exit;
        }
        
        // Check if username exists
        $existingUser = $usersCollection->findOne(['username' => $username]);
        if ($existingUser) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            exit;
        }
        
        // If phone provided, format and check uniqueness
        $formattedPhone = null;
        if (!empty($phone)) {
            $formattedPhone = formatPhone($phone);
            
            if (!preg_match('/^\+[1-9]\d{1,14}$/', $formattedPhone)) {
                echo json_encode(['success' => false, 'message' => 'Invalid phone format']);
                exit;
            }
            
            if (phoneExists($formattedPhone)) {
                echo json_encode(['success' => false, 'message' => 'Phone number already registered']);
                exit;
            }
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $userData = [
            'username' => $username,
            'password_hash' => $hashed_password,
            'user_role' => $user_role,
            'created_by' => $_SESSION['username'],
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'status' => 'active'
        ];
        
        // Add phone if provided
        if ($formattedPhone) {
            $userData['phone'] = $formattedPhone;
        }
        
        // Add role-specific fields
        if ($user_role === 'Student') {
            $userData['studentId'] = sanitize($_POST['studentId'] ?? '');
            $userData['routeId'] = $_POST['routeId'] ?? null;
        } elseif ($user_role === 'Driver') {
            $userData['licenseNumber'] = strtoupper(sanitize($_POST['licenseNumber'] ?? ''));
        } elseif ($user_role === 'Transport In-charge') {
            $userData['department'] = sanitize($_POST['department'] ?? '');
        }
        
        $result = $usersCollection->insertOne($userData);
        
        if ($result->getInsertedCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'User added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add user']);
        }
    }
    
    elseif ($action === 'delete') {
        $user_id = $_POST['user_id'] ?? '';
        
        if (empty($user_id)) {
            echo json_encode(['success' => false, 'message' => 'User ID required']);
            exit;
        }
        
        // Get user to check role
        $targetUser = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
        
        if (!$targetUser) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Validate permissions
        if ($role === 'Admin') {
            $allowed = true;
        } elseif ($role === 'Transport In-charge') {
            $allowed = in_array($targetUser['user_role'], ['Student', 'Driver']);
        } else {
            $allowed = false;
        }
        
        if (!$allowed) {
            echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
            exit;
        }
        
        // Don't allow deleting self
        if ($user_id === $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
            exit;
        }
        
        $result = $usersCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
        
        if ($result->getDeletedCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
        }
    }
    
    elseif ($action === 'change_password') {
        $user_id = $_POST['user_id'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        
        if (empty($user_id) || empty($new_password)) {
            echo json_encode(['success' => false, 'message' => 'User ID and password required']);
            exit;
        }
        
        if (strlen($new_password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            exit;
        }
        
        // Get target user
        $targetUser = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
        
        if (!$targetUser) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        // Validate permissions
        if ($role === 'Admin') {
            $allowed = true;
        } elseif ($role === 'Transport In-charge') {
            $allowed = $targetUser['user_role'] === 'Student';
        } else {
            $allowed = false;
        }
        
        if (!$allowed) {
            echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
            exit;
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $result = $usersCollection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($user_id)],
            ['$set' => [
                'password_hash' => $hashed_password,
                'temp_password' => false,
                'password_changed_at' => new MongoDB\BSON\UTCDateTime(),
                'password_changed_by' => $_SESSION['username']
            ]]
        );
        
        if ($result->getModifiedCount() > 0) {
            // Send SMS with new password
            if (isset($targetUser['phone'])) {
                try {
                    require_once 'sms_config.php';
                    $smsMessage = "CTMS: Your password has been changed by {$_SESSION['username']}. New password: {$new_password}";
                    
                    if (!SMS_TEST_MODE) {
                        require_once '../vendor/autoload.php';
                        $client = new \Twilio\Rest\Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
                        $client->messages->create(
                            $targetUser['phone'],
                            ['from' => TWILIO_PHONE_NUMBER, 'body' => $smsMessage]
                        );
                    }
                    
                    logSMS($targetUser['phone'], $smsMessage, SMS_TEST_MODE ? 'TEST_MODE' : 'SENT', 'PWD_' . uniqid());
                } catch (Exception $smsError) {
                    error_log("SMS Error: " . $smsError->getMessage());
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to change password']);
        }
    }
    
    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    error_log("User management error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Operation failed']);
}
?>