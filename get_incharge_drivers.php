<?php
// This script fetches drivers assigned to routes managed by a specific in-charge.
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in and has the correct role
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Transport In-charge') {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

// NOTE: The logic to link an in-charge to specific routes/drivers is not yet built.
// This script is a placeholder for that future functionality.
// For now, it will return an empty array.

$incharge_id = $_SESSION['user_id']; // The ID of the logged-in in-charge

// Future logic would go here to find drivers on routes managed by this in-charge.

echo json_encode([]); // Returning empty data for now.
?>