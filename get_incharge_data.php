<?php
// This script fetches all data relevant to the currently logged-in in-charge.
require_once 'config.php';
header('Content-Type: application/json');

// Ensure the user is logged in and is a Transport In-charge
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Transport In-charge') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

// Get the logged-in user's ID from the session
$incharge_user_id = new MongoDB\BSON\ObjectId($_SESSION['user_id']);
$response = [];

try {
    // This query finds all allocations assigned to the in-charge and joins the related data.
    $pipeline = [
        ['$match' => ['incharge_id' => $incharge_user_id]],
        ['$lookup' => ['from' => 'buses', 'localField' => 'bus_id', 'foreignField' => '_id', 'as' => 'busInfo']],
        ['$lookup' => ['from' => 'drivers', 'localField' => 'driver_id', 'foreignField' => '_id', 'as' => 'driverInfo']],
        ['$lookup' => ['from' => 'routes', 'localField' => 'route_id', 'foreignField' => '_id', 'as' => 'routeInfo']],
        ['$unwind' => '$busInfo'],
        ['$unwind' => '$driverInfo'],
        ['$unwind' => '$routeInfo'],
        ['$project' => [
            'bus_id' => ['$toString' => '$busInfo._id'],
            'bus_number' => '$busInfo.bus_number',
            'bus_status' => '$busInfo.status',
            'driver_name' => '$driverInfo.name',
            'driver_status' => '$driverInfo.status',
            'route_name' => '$routeInfo.route_name',
            '_id' => 0
        ]]
    ];
    
    $allocations = iterator_to_array($allocationsCollection->aggregate($pipeline));

    // Also fetch notifications that are relevant to the buses this in-charge manages
    $bus_numbers_managed = array_column($allocations, 'bus_number');
    $notification_query = [];
    if (!empty($bus_numbers_managed)) {
        // Create a regex to find notifications containing any of the managed bus numbers
        $notification_query = ['message' => ['$regex' => implode('|', $bus_numbers_managed), '$options' => 'i']];
    }
    $notifications_cursor = $notificationsCollection->find($notification_query, ['sort' => ['timestamp' => -1]]);
    $notifications = [];
    foreach ($notifications_cursor as $doc) {
        $doc['_id'] = (string)$doc['_id'];
        $doc['timestamp'] = $doc['timestamp']->toDateTime()->format('Y-m-d H:i:s');
        $notifications[] = $doc;
    }

    // Combine all data into a single response
    $response = [
        'managed_allocations' => $allocations,
        'notifications' => $notifications
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'A database error occurred: ' . $e->getMessage()]);
}
?>