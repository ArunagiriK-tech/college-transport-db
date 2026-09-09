<?php
// This script adds a new notification to the database.
require_once 'config.php';

header('Content-Type: application/json');

// This action should be restricted to Admins
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$message = trim($_POST['message'] ?? '');
$type = trim($_POST['type'] ?? 'General');

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message is required.']);
    exit;
}

try {
    $result = $notificationsCollection->insertOne([
        'message' => $message,
        'type' => $type,
        'timestamp' => new MongoDB\BSON\UTCDateTime(),
        'is_read' => false
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Notification created successfully.',
        'id' => (string)$result->getInsertedId()
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>