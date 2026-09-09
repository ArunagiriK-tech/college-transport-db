<?php
// This script fetches all dashboard data for a specific in-charge.
require_once 'config.php';
header('Content-Type: application/json');

// Use the correct session variables
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Transport In-charge') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

$incharge_user_id = new MongoDB\BSON\ObjectId($_SESSION['user_id']);
$response = [
    'success' => true,
    'incharge' => null,
    'allocations' => []
];

try {
    // 1. Find the incharge's profile
    $incharge = $inchargesCollection->findOne(['user_id' => $incharge_user_id]);
    if ($incharge) {
        $response['incharge'] = iterator_to_array($incharge);
    }

    // 2. Find all allocations managed by this in-charge
    // (This assumes an 'incharge_id' field is added to the allocations collection)
    $allocations = $allocationsCollection->find(['incharge_id' => $incharge_user_id]);
    $response['allocations'] = iterator_to_array($allocations);

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>