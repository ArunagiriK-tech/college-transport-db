<?php
// This script deletes a notification record.
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = $_POST['id'] ?? '';

if (empty($id)) {
    echo json_encode(['success' => false, 'message' => 'Missing notification ID.']);
    exit;
}

try {
    $result = $notificationsCollection->deleteOne([
        '_id' => new MongoDB\BSON\ObjectId($id)
    ]);

    if ($result->getDeletedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Notification deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Notification not found.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>