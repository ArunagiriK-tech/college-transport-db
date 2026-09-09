<?php
// get_gps.php - Fetches all bus GPS locations
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Get only recent locations (within last 30 minutes)
    $thirtyMinutesAgo = new DateTime('-30 minutes');
    $thirtyMinutesAgoTimestamp = new MongoDB\BSON\UTCDateTime($thirtyMinutesAgo->getTimestamp() * 1000);
    
    $cursor = $gpsCollection->find(
        [
            'timestamp' => ['$gte' => $thirtyMinutesAgoTimestamp]
        ],
        ['sort' => ['timestamp' => -1]]
    );
    
    $locations = [];
    foreach ($cursor as $doc) {
        $timestamp = 'Unknown';
        
        if (isset($doc['timestamp']) && $doc['timestamp'] instanceof MongoDB\BSON\UTCDateTime) {
            $timestamp = $doc['timestamp']->toDateTime()->format('Y-m-d H:i:s');
        } elseif (isset($doc['last_updated'])) {
            $timestamp = $doc['last_updated'];
        }
        
        $locations[] = [
            '_id' => (string)$doc['_id'],
            'bus_number' => $doc['bus_number'] ?? 'Unknown',
            'lat' => (float)($doc['lat'] ?? 0),
            'lng' => (float)($doc['lng'] ?? 0),
            'status' => $doc['status'] ?? 'Unknown',
            'timestamp' => $timestamp
        ];
    }
    
    echo json_encode($locations);
    
} catch (Exception $e) {
    error_log("Error fetching GPS locations: " . $e->getMessage());
    echo json_encode([]);
}
?>