<?php
// This script fetches data for buses assigned to a specific in-charge.
require_once 'config.php'; // Includes the MongoDB connection and starts the session

header('Content-Type: application/json');

// Check if user is logged in and has the correct role [cite: 21]
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Transport In-charge') {
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

// NOTE: The logic to link an in-charge to specific buses is not yet built.
// This script is a placeholder for that future functionality.
// For now, it will return an empty array.

$incharge_id = $_SESSION['user_id']; // The ID of the logged-in in-charge

// Future logic would go here to find buses managed by this in-charge.

echo json_encode([]); // Returning empty data for now.
?>