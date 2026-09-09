<?php
// This script creates a notification and sends an SMS alert.
require_once 'vendor/autoload.php'; // For Twilio
require_once 'config.php';
use Twilio\Rest\Client;

header('Content-Type: application/json');

// Ensure an Admin is sending the alert
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$bus_id = $_POST['bus_id'] ?? '';
$alert_type = $_POST['alert_type'] ?? '';
$custom_message = $_POST['custom_message'] ?? '';
$phone_number = $_POST['phone_number'] ?? ''; // Phone number to send SMS to

if (empty($bus_id) || empty($alert_type) || empty($phone_number)) {
    echo json_encode(['success' => false, 'message' => 'Bus, Alert Type, and Phone Number are required.']);
    exit;
}

// Find the bus to get its number
$bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus_id)]);
if (!$bus) {
    echo json_encode(['success' => false, 'message' => 'Selected bus not found.']);
    exit;
}
$bus_number = $bus['bus_number'];

// --- Construct the Message ---
$final_message = '';
switch ($alert_type) {
    case 'Breakdown':
        $final_message = "ALERT: Bus {$bus_number} has suffered a breakdown. Please wait for further instructions.";
        break;
    case 'Delay':
        $final_message = "UPDATE: Bus {$bus_number} is running late due to traffic. We apologize for the inconvenience.";
        break;
    case 'ServiceDue':
        $final_message = "REMINDER: Bus {$bus_number} is due for scheduled maintenance soon.";
        break;
    case 'Custom':
        if (empty($custom_message)) {
            echo json_encode(['success' => false, 'message' => 'Custom message cannot be empty.']);
            exit;
        }
        $final_message = "NOTICE (Bus {$bus_number}): " . $custom_message;
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid alert type.']);
        exit;
}

// --- 1. Save to Notifications Collection ---
$notificationsCollection->insertOne([
    'type' => $alert_type,
    'message' => $final_message,
    'timestamp' => new MongoDB\BSON\UTCDateTime()
]);

// --- 2. Send SMS via Twilio ---
$account_sid = "[REDACTED_TWILIO_SID]"; // REPLACE with your SID
$auth_token  = "[REDACTED_TWILIO_TOKEN]";               // REPLACE with your Token
$twilio_number = "[REDACTED_TWILIO_PHONE]";                // REPLACE with your Twilio Number

try {
    $client = new Client($account_sid, $auth_token);
    $client->messages->create($phone_number, [
        'from' => $twilio_number, 
        'body' => $final_message
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Alert sent successfully as a notification and SMS.']);

} catch (Exception $e) {
    // If SMS fails, the notification was still saved.
    echo json_encode(['success' => false, 'message' => 'Notification saved, but SMS failed: ' . $e->getMessage()]);
}
?>