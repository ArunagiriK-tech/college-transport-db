<?php
// send_message.php - Send messages between users
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $recipient_type = sanitize($_POST['recipient_type'] ?? ''); // 'all', 'role', 'specific', 'admin'
    $recipient_id = $_POST['recipient_id'] ?? '';
    $recipient_role = sanitize($_POST['recipient_role'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $send_sms = isset($_POST['send_sms']) && $_POST['send_sms'] === '1';
    
    if (empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Subject and message are required']);
        exit;
    }
    
    $sender_role = $_SESSION['role'];
    $sender_id = $_SESSION['user_id'];
    $sender_name = $_SESSION['username'];
    
    // Validate permissions
    $canSend = false;
    $recipients = [];
    
    // Admin can send to everyone
    if ($sender_role === 'Admin') {
        $canSend = true;
        
        if ($recipient_type === 'all') {
            $allUsers = $usersCollection->find();
            foreach ($allUsers as $user) {
                if ((string)$user['_id'] !== $sender_id) {
                    $recipients[] = [
                        'user_id' => (string)$user['_id'],
                        'username' => $user['username'],
                        'phone' => $user['phone'] ?? null,
                        'role' => $user['user_role']
                    ];
                }
            }
        } elseif ($recipient_type === 'role' && !empty($recipient_role)) {
            $roleUsers = $usersCollection->find(['user_role' => $recipient_role]);
            foreach ($roleUsers as $user) {
                $recipients[] = [
                    'user_id' => (string)$user['_id'],
                    'username' => $user['username'],
                    'phone' => $user['phone'] ?? null,
                    'role' => $user['user_role']
                ];
            }
        } elseif ($recipient_type === 'specific' && !empty($recipient_id)) {
            $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($recipient_id)]);
            if ($user) {
                $recipients[] = [
                    'user_id' => (string)$user['_id'],
                    'username' => $user['username'],
                    'phone' => $user['phone'] ?? null,
                    'role' => $user['user_role']
                ];
            }
        }
    }
    
    // Transport In-charge can send to their bus drivers and students
    elseif ($sender_role === 'Transport In-charge') {
        $canSend = true;
        $incharge = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($sender_id)]);
        
        if ($recipient_type === 'drivers') {
            // Find driver assigned to their bus
            if (isset($incharge['busNumber'])) {
                $allocation = $allocationsCollection->findOne(['bus_id' => ['$exists' => true]]);
                // Get driver from allocation
                $drivers = $driversCollection->find();
                foreach ($drivers as $driver) {
                    $driverUser = $usersCollection->findOne(['licenseNumber' => $driver['license_details']]);
                    if ($driverUser) {
                        $recipients[] = [
                            'user_id' => (string)$driverUser['_id'],
                            'username' => $driverUser['username'],
                            'phone' => $driverUser['phone'] ?? null,
                            'role' => 'Driver'
                        ];
                    }
                }
            }
        } elseif ($recipient_type === 'students') {
            // Find students on their route
            if (isset($incharge['busNumber'])) {
                $students = $usersCollection->find(['user_role' => 'Student']);
                foreach ($students as $student) {
                    $recipients[] = [
                        'user_id' => (string)$student['_id'],
                        'username' => $student['username'],
                        'phone' => $student['phone'] ?? null,
                        'role' => 'Student'
                    ];
                }
            }
        } elseif ($recipient_type === 'admin') {
            $admins = $usersCollection->find(['user_role' => 'Admin']);
            foreach ($admins as $admin) {
                $recipients[] = [
                    'user_id' => (string)$admin['_id'],
                    'username' => $admin['username'],
                    'phone' => $admin['phone'] ?? null,
                    'role' => 'Admin'
                ];
            }
        }
    }
    
    // Driver can send to Admin and their In-charge
    elseif ($sender_role === 'Driver') {
        $canSend = true;
        if ($recipient_type === 'admin') {
            $admins = $usersCollection->find(['user_role' => 'Admin']);
            foreach ($admins as $admin) {
                $recipients[] = [
                    'user_id' => (string)$admin['_id'],
                    'username' => $admin['username'],
                    'phone' => $admin['phone'] ?? null,
                    'role' => 'Admin'
                ];
            }
        }
    }
    
    // Security can send to Admin
    elseif ($sender_role === 'Security') {
        $canSend = true;
        if ($recipient_type === 'admin') {
            $admins = $usersCollection->find(['user_role' => 'Admin']);
            foreach ($admins as $admin) {
                $recipients[] = [
                    'user_id' => (string)$admin['_id'],
                    'username' => $admin['username'],
                    'phone' => $admin['phone'] ?? null,
                    'role' => 'Admin'
                ];
            }
        }
    }
    
    if (!$canSend || empty($recipients)) {
        echo json_encode(['success' => false, 'message' => 'No valid recipients or insufficient permissions']);
        exit;
    }
    
    // Create messages collection if not exists
    $messagesCollection = $db->messages;
    
    // Insert messages for each recipient
    $sentCount = 0;
    $smsCount = 0;
    
    foreach ($recipients as $recipient) {
        $messageDoc = [
            'sender_id' => $sender_id,
            'sender_name' => $sender_name,
            'sender_role' => $sender_role,
            'recipient_id' => $recipient['user_id'],
            'recipient_name' => $recipient['username'],
            'recipient_role' => $recipient['role'],
            'subject' => $subject,
            'message' => $message,
            'read' => false,
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'sent_at' => date('Y-m-d H:i:s')
        ];
        
        $messagesCollection->insertOne($messageDoc);
        $sentCount++;
        
        // Send SMS if requested and phone available
        if ($send_sms && !empty($recipient['phone'])) {
            try {
                require_once 'sms_config.php';
                
                $smsMessage = "CTMS Message from {$sender_name} ({$sender_role}): {$subject} - {$message}";
                
                if (!SMS_TEST_MODE) {
                    require_once '../vendor/autoload.php';
                    $client = new \Twilio\Rest\Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
                    $client->messages->create(
                        $recipient['phone'],
                        [
                            'from' => TWILIO_PHONE_NUMBER,
                            'body' => $smsMessage
                        ]
                    );
                }
                
                logSMS($recipient['phone'], $smsMessage, SMS_TEST_MODE ? 'TEST_MODE' : 'SENT', 'MSG_' . uniqid());
                $smsCount++;
                
            } catch (Exception $smsError) {
                error_log("SMS Error: " . $smsError->getMessage());
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Message sent to {$sentCount} recipient(s)" . ($send_sms ? ", {$smsCount} SMS sent" : ''),
        'sent_count' => $sentCount,
        'sms_count' => $smsCount
    ]);
    
} catch (Exception $e) {
    error_log("Message send error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}
?>