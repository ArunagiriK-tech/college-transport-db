<?php
// This script marks a notification as 'read'.
require 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin'])) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$id = $_POST['id'] ?? '';

if (empty($id)) {
    echo json_encode(["success" => false, "message" => "Missing notification ID."]);
    exit;
}

try {
    $result = $notificationsCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => ['is_read' => true]]
    );
    if ($result->getModifiedCount() > 0) {
        echo json_encode(["success" => true, "message" => "Notification marked as read."]);
    } else {
        echo json_encode(["success" => false, "message" => "Notification not found or already read."]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>