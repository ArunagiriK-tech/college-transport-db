<?php
// check_capacity.php - Checks for bus capacity overload
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Aggregation pipeline to check capacity
    $pipeline = [
        [
            '$lookup' => [
                'from' => 'buses',
                'localField' => 'bus_id',
                'foreignField' => '_id',
                'as' => 'busInfo'
            ]
        ],
        [
            '$lookup' => [
                'from' => 'routes',
                'localField' => 'route_id',
                'foreignField' => '_id',
                'as' => 'routeInfo'
            ]
        ],
        ['$unwind' => '$busInfo'],
        ['$unwind' => '$routeInfo'],
        [
            '$project' => [
                'route_name' => '$routeInfo.route_name',
                'student_count' => '$routeInfo.student_count',
                'bus_capacity' => '$busInfo.capacity',
                'bus_number' => '$busInfo.bus_number',
                'bus_id' => '$bus_id',
                'route_id' => '$route_id'
            ]
        ]
    ];
    
    $cursor = $allocationsCollection->aggregate($pipeline);
    $overloadCount = 0;
    
    foreach ($cursor as $alloc) {
        $studentCount = (int)($alloc['student_count'] ?? 0);
        $busCapacity = (int)($alloc['bus_capacity'] ?? 0);
        
        if ($studentCount > $busCapacity) {
            $overload = $studentCount - $busCapacity;
            $message = "⚠️ CAPACITY ALERT: Bus {$alloc['bus_number']} is overloaded by {$overload} students! Route '{$alloc['route_name']}' has {$studentCount} students but bus capacity is only {$busCapacity}.";
            
            // Check if similar notification already exists (within last hour)
            $oneHourAgo = new DateTime('-1 hour');
            $existing = $notificationsCollection->findOne([
                'type' => 'capacity_warning',
                'message' => ['$regex' => preg_quote($alloc['bus_number'], '/')],
                'created_at' => ['$gte' => new MongoDB\BSON\UTCDateTime($oneHourAgo->getTimestamp() * 1000)]
            ]);
            
            if (!$existing) {
                $notificationsCollection->insertOne([
                    'type' => 'capacity_warning',
                    'message' => $message,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'read' => false,
                    'bus_id' => $alloc['bus_id'],
                    'route_id' => $alloc['route_id']
                ]);
                $overloadCount++;
            }
        }
    }
    
    if ($overloadCount > 0) {
        echo json_encode([
            'success' => true, 
            'message' => "Found {$overloadCount} overloaded bus(es)",
            'count' => $overloadCount
        ]);
    } else {
        echo json_encode([
            'success' => true, 
            'message' => 'All buses are within capacity',
            'count' => 0
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error checking capacity: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Capacity check failed']);
}
?>