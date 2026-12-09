<?php
// send_alert.php - Drivers and Security send alerts to admin
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $role = $_SESSION['role'];
    
    // Only Driver and Security can send alerts
    if (!in_array($role, ['Driver', 'Security'])) {
        echo json_encode(['success' => false, 'message' => 'Only drivers and security can send alerts']);
        exit;
    }
    
    $alert_type = sanitize($_POST['alert_type'] ?? ''); // Breakdown, Emergency, Issue, Report
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $send_sms = isset($_POST['send_sms']) && $_POST['send_sms'] === '1';
    
    if (empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Subject and message are required']);
        exit;
    }
    
    // Create alert
    $alertsCollection = $db->alerts;
    $alertDoc = [
        'alert_type' => $alert_type,
        'subject' => $subject,
        'message' => $message,
        'bus_number' => $bus_number,
        'location' => $location,
        'sender_id' => $_SESSION['user_id'],
        'sender_name' => $_SESSION['username'],
        'sender_role' => $role,
        'status' => 'Active',
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'sent_at' => date('Y-m-d H:i:s')
    ];
    
    $result = $alertsCollection->insertOne($alertDoc);
    
    if ($result->getInsertedCount() > 0) {
        // Send to all admins
        $messagesCollection = $db->messages;
        $admins = $usersCollection->find(['user_role' => 'Admin']);
        
        $alertMessage = "🚨 ALERT: {$alert_type}\n\n";
        $alertMessage .= "From: {$_SESSION['username']} ({$role})\n";
        if (!empty($bus_number)) {
            $alertMessage .= "Bus: {$bus_number}\n";
        }
        if (!empty($location)) {
            $alertMessage .= "Location: {$location}\n";
        }
        $alertMessage .= "\nSubject: {$subject}\n\n";
        $alertMessage .= "Details:\n{$message}";
        
        $sentCount = 0;
        $smsCount = 0;
        
        foreach ($admins as $admin) {
            $messagesCollection->insertOne([
                'sender_id' => $_SESSION['user_id'],
                'sender_name' => $_SESSION['username'],
                'sender_role' => $role,
                'recipient_id' => (string)$admin['_id'],
                'recipient_name' => $admin['username'],
                'recipient_role' => 'Admin',
                'subject' => "🚨 {$alert_type}: {$subject}",
                'message' => $alertMessage,
                'read' => false,
                'priority' => 'high',
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'sent_at' => date('Y-m-d H:i:s')
            ]);
            $sentCount++;
            
            // Send SMS if requested
            if ($send_sms && isset($admin['phone'])) {
                try {
                    require_once __DIR__ . '/sms_config.php';
                    
                    $smsText = "CTMS ALERT: {$alert_type} from {$_SESSION['username']}. {$subject}. Bus: {$bus_number}. Location: {$location}";
                    
                    if (!SMS_TEST_MODE) {
                        require_once '../vendor/autoload.php';
                        $client = new \Twilio\Rest\Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
                        $client->messages->create(
                            $admin['phone'],
                            ['from' => TWILIO_PHONE_NUMBER, 'body' => $smsText]
                        );
                    }
                    
                    logSMS($admin['phone'], $smsText, SMS_TEST_MODE ? 'TEST_MODE' : 'SENT', 'ALERT_' . uniqid());
                    $smsCount++;
                    
                } catch (Exception $smsError) {
                    error_log("SMS Error: " . $smsError->getMessage());
                }
            }
        }
        
        // Create notification
        $notificationsCollection->insertOne([
            'type' => 'alert_' . strtolower($alert_type),
            'message' => "🚨 {$alert_type} from {$_SESSION['username']}: {$subject}",
            'timestamp' => date('Y-m-d H:i:s'),
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'read' => false,
            'priority' => 'high'
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => "Alert sent to {$sentCount} admin(s)" . ($send_sms ? ", {$smsCount} SMS sent" : ''),
            'sent_count' => $sentCount,
            'sms_count' => $smsCount
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send alert']);
    }
    
} catch (Exception $e) {
    error_log("Send alert error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to send alert']);
}
?>