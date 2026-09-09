<?php
// generate_driver_report.php - Driver generates bus report
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Driver')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    $start_km = (int)($_POST['start_km'] ?? 0);
    $end_km = (int)($_POST['end_km'] ?? 0);
    $fuel_consumed = sanitize($_POST['fuel_consumed'] ?? '');
    $students_transported = (int)($_POST['students_transported'] ?? 0);
    $trips_completed = (int)($_POST['trips_completed'] ?? 0);
    $issues_faced = sanitize($_POST['issues_faced'] ?? 'None');
    $maintenance_needed = sanitize($_POST['maintenance_needed'] ?? 'No');
    $remarks = sanitize($_POST['remarks'] ?? '');
    $send_to_admin = isset($_POST['send_to_admin']) && $_POST['send_to_admin'] === '1';
    
    if (empty($bus_number)) {
        echo json_encode(['success' => false, 'message' => 'Bus number is required']);
        exit;
    }
    
    $km_traveled = $end_km - $start_km;
    
    $reportDoc = [
        'report_type' => 'driver_report',
        'bus_number' => $bus_number,
        'driver_name' => $_SESSION['username'],
        'driver_id' => $_SESSION['user_id'],
        'date' => $date,
        'start_km' => $start_km,
        'end_km' => $end_km,
        'km_traveled' => $km_traveled,
        'fuel_consumed' => $fuel_consumed,
        'students_transported' => $students_transported,
        'trips_completed' => $trips_completed,
        'issues_faced' => $issues_faced,
        'maintenance_needed' => $maintenance_needed,
        'remarks' => $remarks,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'submitted_at' => date('Y-m-d H:i:s')
    ];
    
    $reportsCollection = $db->driver_reports;
    $result = $reportsCollection->insertOne($reportDoc);
    
    if ($result->getInsertedCount() > 0) {
        // Send to admin if requested
        if ($send_to_admin) {
            $messagesCollection = $db->messages;
            $admins = $usersCollection->find(['user_role' => 'Admin']);
            
            $reportMessage = "DRIVER REPORT - {$date}\n\n";
            $reportMessage .= "Driver: {$_SESSION['username']}\n";
            $reportMessage .= "Bus: {$bus_number}\n";
            $reportMessage .= "KM Traveled: {$km_traveled} km\n";
            $reportMessage .= "Fuel Consumed: {$fuel_consumed}\n";
            $reportMessage .= "Students Transported: {$students_transported}\n";
            $reportMessage .= "Trips Completed: {$trips_completed}\n";
            $reportMessage .= "Issues: {$issues_faced}\n";
            $reportMessage .= "Maintenance Needed: {$maintenance_needed}\n";
            if (!empty($remarks)) {
                $reportMessage .= "Remarks: {$remarks}";
            }
            
            foreach ($admins as $admin) {
                $messagesCollection->insertOne([
                    'sender_id' => $_SESSION['user_id'],
                    'sender_name' => $_SESSION['username'],
                    'sender_role' => 'Driver',
                    'recipient_id' => (string)$admin['_id'],
                    'recipient_name' => $admin['username'],
                    'recipient_role' => 'Admin',
                    'subject' => "Driver Report - {$bus_number} - {$date}",
                    'message' => $reportMessage,
                    'read' => false,
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'sent_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Report submitted successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
    }
    
} catch (Exception $e) {
    error_log("Driver report error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
}
?>