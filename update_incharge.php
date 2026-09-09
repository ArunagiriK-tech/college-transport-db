<?php
// This script updates an existing in-charge's details.
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = $_POST['id'] ?? '';
$department = trim($_POST['department'] ?? '');
// Note: Changing the 'user_id' or 'name' would be a more complex operation.
// This update focuses on editable details like the department.

if (empty($id) || empty($department)) {
    echo json_encode(['success' => false, 'message' => 'Missing ID or department information.']);
    exit;
}

$result = $inchargesCollection->updateOne(
    ['_id' => new MongoDB\BSON\ObjectId($id)],
    ['$set' => [
        'department' => $department
        // Add other updatable fields here
    ]]
);

if ($result->getModifiedCount() > 0) {
    echo json_encode(['success' => true, 'message' => 'In-charge updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update or no changes were made.']);
}
?>