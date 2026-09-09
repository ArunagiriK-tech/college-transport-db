<?php
// This script updates the status of a specific driver.
require_once 'config.php';

header('Content-Type: application/json');

// This action should typically be restricted to Admins or Transport In-charges
if (!isset($_SESSION['loggedin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$id = $_POST['id'] ?? '';
$status = $_POST['status'] ?? '';

if (empty($id) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Missing ID or status.']);
    exit;
}

try {
    $result = $driversCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($id)],
        ['$set' => ['status' => $status]]
    );

    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Driver status updated.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Driver not found or status unchanged.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>