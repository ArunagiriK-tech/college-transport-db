<?php
// This script fetches routes assigned to a specific in-charge.
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in and has the correct role
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Transport In-charge') {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

// NOTE: The logic to link an in-charge to specific routes is not yet built.
// This script is a placeholder for that future functionality.
// For now, it will return an empty array, as the data model doesn't yet support this query.

$incharge_id = $_SESSION['user_id']; // The ID of the logged-in in-charge

// Future logic would go here to find routes managed by this in-charge.
// For example: $routesManaged = $routesCollection->find(['incharge_id' => new MongoDB\BSON\ObjectId($incharge_id)]);

echo json_encode([]); // Returning empty data for now.
?>