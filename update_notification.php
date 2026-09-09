<?php
// This script updates the content of an existing notification.
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = $_POST['id'] ?? '';
$message = trim($_POST['message'] ?? '');
$type = trim($_POST['type'] ?? '');

if (empty($id) || empty($message) || empty($type)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

try {
    $result = $notificationsCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => [
            'message' => $message,
            'type' => $type,
            'timestamp' => new MongoDB\BSON\UTCDateTime() // Update timestamp on edit
        ]]
    );

    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification updated.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not updated or no changes made.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>