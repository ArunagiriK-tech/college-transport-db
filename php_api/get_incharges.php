<?php
// get_incharges.php - Fetches all transport in-charges
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Authorization check
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    // Aggregate to join user details with incharge collection
    $pipeline = [
        [
            '$lookup' => [
                'from' => 'app_users',
                'localField' => 'user_id',
                'foreignField' => '_id',
                'as' => 'userInfo'
            ]
        ],
        ['$unwind' => ['path' => '$userInfo', 'preserveNullAndEmptyArrays' => true]],
        [
            '$project' => [
                '_id' => ['$toString' => '$_id'],
                'user_id' => ['$toString' => '$user_id'],
                'name' => ['$ifNull' => ['$userInfo.username', '$name']],
                'department' => 1,
                'busNumber' => ['$ifNull' => ['$userInfo.busNumber', 'Not Assigned']],
                'created_at' => 1
            ]
        ],
        ['$sort' => ['name' => 1]]
    ];
    
    $cursor = $inchargesCollection->aggregate($pipeline);
    $incharges = iterator_to_array($cursor);
    
    echo json_encode(array_values($incharges));
    
} catch (Exception $e) {
    error_log("Error fetching in-charges: " . $e->getMessage());
    echo json_encode([]);
}
?>