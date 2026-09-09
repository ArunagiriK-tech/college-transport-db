<?php
// get_allocations.php - Fetches all allocation records with joined details
require_once '../config.php';

header('Content-Type: application/json');

try {
    // MongoDB aggregation pipeline to join buses, drivers, routes, and in-charges
    $pipeline = [
        // Lookup bus details
        [
            '$lookup' => [
                'from' => 'buses',
                'localField' => 'bus_id',
                'foreignField' => '_id',
                'as' => 'busInfo'
            ]
        ],
        // Lookup driver details
        [
            '$lookup' => [
                'from' => 'drivers',
                'localField' => 'driver_id',
                'foreignField' => '_id',
                'as' => 'driverInfo'
            ]
        ],
        // Lookup route details
        [
            '$lookup' => [
                'from' => 'routes',
                'localField' => 'route_id',
                'foreignField' => '_id',
                'as' => 'routeInfo'
            ]
        ],
        // Lookup in-charge details from users collection
        [
            '$lookup' => [
                'from' => 'app_users',
                'localField' => 'incharge_id',
                'foreignField' => '_id',
                'as' => 'inchargeInfo'
            ]
        ],
        // Unwind arrays (convert from array to object)
        ['$unwind' => ['path' => '$busInfo', 'preserveNullAndEmptyArrays' => true]],
        ['$unwind' => ['path' => '$driverInfo', 'preserveNullAndEmptyArrays' => true]],
        ['$unwind' => ['path' => '$routeInfo', 'preserveNullAndEmptyArrays' => true]],
        ['$unwind' => ['path' => '$inchargeInfo', 'preserveNullAndEmptyArrays' => true]],
        // Project final output
        [
            '$project' => [
                'allocation_id' => ['$toString' => '$_id'],
                'bus_number' => ['$ifNull' => ['$busInfo.bus_number', 'N/A']],
                'bus_capacity' => ['$ifNull' => ['$busInfo.capacity', 0]],
                'driver_name' => ['$ifNull' => ['$driverInfo.name', 'N/A']],
                'route_name' => ['$ifNull' => ['$routeInfo.route_name', 'N/A']],
                'student_count' => ['$ifNull' => ['$routeInfo.student_count', 0]],
                'incharge_name' => ['$ifNull' => ['$inchargeInfo.username', 'Not Assigned']],
                'created_at' => 1,
                '_id' => 0
            ]
        ]
    ];
    
    $cursor = $allocationsCollection->aggregate($pipeline);
    $allocations = iterator_to_array($cursor);
    
    echo json_encode(array_values($allocations));
    
} catch (Exception $e) {
    error_log("Error fetching allocations: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch allocations']);
}
?>