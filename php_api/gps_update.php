<?php
// gps_update.php - Updates bus GPS location
require_once '../config.php';

header('Content-Type: application/json');

try {
    $bus_number = sanitize($_POST['bus_number'] ?? $_GET['bus_number'] ?? '');
    $lat = $_POST['lat'] ?? $_GET['lat'] ?? '';
    $lng = $_POST['lng'] ?? $_GET['lng'] ?? '';
    $status = sanitize($_POST['status'] ?? $_GET['status'] ?? 'On Duty');
    
    // Validation
    if (empty($bus_number)) {
        echo json_encode(['success' => false, 'message' => 'Bus number is required']);
        exit;
    }
    
    if (empty($lat) || empty($lng)) {
        echo json_encode(['success' => false, 'message' => 'Latitude and longitude are required']);
        exit;
    }
    
    // Validate coordinates
    $latitude = (float)$lat;
    $longitude = (float)$lng;
    
    if ($latitude < -90 || $latitude > 90) {
        echo json_encode(['success' => false, 'message' => 'Invalid latitude']);
        exit;
    }
    
    if ($longitude < -180 || $longitude > 180) {
        echo json_encode(['success' => false, 'message' => 'Invalid longitude']);
        exit;
    }
    
    // Check if bus exists
    $bus = $busesCollection->findOne(['bus_number' => strtoupper($bus_number)]);
    if (!$bus) {
        echo json_encode(['success' => false, 'message' => 'Bus not found in system']);
        exit;
    }
    
    // Update or insert GPS location
    $result = $gpsCollection->updateOne(
        ['bus_number' => strtoupper($bus_number)],
        ['$set' => [
            'bus_id' => $bus['_id'],
            'lat' => $latitude,
            'lng' => $longitude,
            'status' => $status,
            'timestamp' => new MongoDB\BSON\UTCDateTime(),
            'last_updated' => date('Y-m-d H:i:s')
        ]],
        ['upsert' => true]
    );
    
    // Update bus status in buses collection
    $busesCollection->updateOne(
        ['_id' => $bus['_id']],
        ['$set' => [
            'status' => 'On Duty',
            'last_location_update' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    echo json_encode([
        'success' => true, 
        'message' => 'GPS location updated successfully',
        'bus_number' => strtoupper($bus_number),
        'coordinates' => ['lat' => $latitude, 'lng' => $longitude]
    ]);
    
} catch (Exception $e) {
    error_log("Error updating GPS: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update GPS location']);
}
?>