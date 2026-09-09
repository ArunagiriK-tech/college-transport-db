// ============================================
// FILE 5: php_api/generate_driver_report.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Driver')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $busNumber = trim($_POST['bus_number'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $startKm = intval($_POST['start_km'] ?? 0);
    $endKm = intval($_POST['end_km'] ?? 0);
    $tripsCompleted = intval($_POST['trips_completed'] ?? 0);
    $studentsTransported = intval($_POST['students_transported'] ?? 0);
    $fuelConsumed = trim($_POST['fuel_consumed'] ?? '');
    $maintenanceNeeded = trim($_POST['maintenance_needed'] ?? 'No');
    $issuesFaced = trim($_POST['issues_faced'] ?? 'None');
    $remarks = trim($_POST['remarks'] ?? '');
    
    if (!$busNumber || !$date || $startKm <= 0 || $endKm <= 0) {
        echo json_encode(['success' => false, 'message' => 'Required fields missing']);
        exit;
    }
    
    $kmTraveled = $endKm - $startKm;
    
    if ($kmTraveled < 0) {
        echo json_encode(['success' => false, 'message' => 'End KM must be greater than Start KM']);
        exit;
    }
    
    $reportDoc = [
        'type' => 'Driver Daily Report',
        'bus_number' => $busNumber,
        'driver_name' => $_SESSION['username'],
        'date' => $date,
        'start_km' => $startKm,
        'end_km' => $endKm,
        'km_traveled' => $kmTraveled,
        'trips_completed' => $tripsCompleted,
        'students_transported' => $studentsTransported,
        'fuel_consumed' => $fuelConsumed,
        'maintenance_needed' => $maintenanceNeeded,
        'issues_faced' => $issuesFaced,
        'remarks' => $remarks,
        'submitted_at' => new MongoDB\BSON\UTCDateTime(),
        'submitted_date' => date('Y-m-d H:i:s')
    ];
    
    $reportsCollection->insertOne($reportDoc);
    
    // Create notification for admin if maintenance needed
    if ($maintenanceNeeded !== 'No') {
        $notificationsCollection->insertOne([
            'message' => "Bus {$busNumber} needs {$maintenanceNeeded} maintenance - reported by driver " . $_SESSION['username'],
            'type' => 'maintenance',
            'bus_number' => $busNumber,
            'timestamp' => new MongoDB\BSON\UTCDateTime(),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Report submitted successfully']);
} catch (Exception $e) {
    error_log("Generate driver report error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>