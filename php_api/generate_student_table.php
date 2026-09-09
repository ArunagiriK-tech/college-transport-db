<?php
// generate_student_table.php - In-charge generates student attendance table
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Transport In-charge')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $date = $_POST['date'] ?? date('Y-m-d');
    $bus_number = sanitize($_POST['bus_number'] ?? '');
    $route_name = sanitize($_POST['route_name'] ?? '');
    $student_data = $_POST['student_data'] ?? ''; // JSON string
    $total_students = (int)($_POST['total_students'] ?? 0);
    $present_count = (int)($_POST['present_count'] ?? 0);
    $absent_count = (int)($_POST['absent_count'] ?? 0);
    $remarks = sanitize($_POST['remarks'] ?? '');
    $send_to_admin = isset($_POST['send_to_admin']) && $_POST['send_to_admin'] === '1';
    
    if (empty($bus_number)) {
        echo json_encode(['success' => false, 'message' => 'Bus number is required']);
        exit;
    }
    
    $reportDoc = [
        'report_type' => 'student_table',
        'bus_number' => $bus_number,
        'route_name' => $route_name,
        'incharge_name' => $_SESSION['username'],
        'incharge_id' => $_SESSION['user_id'],
        'date' => $date,
        'total_students' => $total_students,
        'present_count' => $present_count,
        'absent_count' => $absent_count,
        'attendance_percentage' => $total_students > 0 ? round(($present_count / $total_students) * 100, 2) : 0,
        'student_data' => $student_data,
        'remarks' => $remarks,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'submitted_at' => date('Y-m-d H:i:s')
    ];
    
    $reportsCollection = $db->student_reports;
    $result = $reportsCollection->insertOne($reportDoc);
    
    if ($result->getInsertedCount() > 0) {
        // Send to admin if requested
        if ($send_to_admin) {
            $messagesCollection = $db->messages;
            $admins = $usersCollection->find(['user_role' => 'Admin']);
            
            $reportMessage = "STUDENT ATTENDANCE REPORT - {$date}\n\n";
            $reportMessage .= "In-charge: {$_SESSION['username']}\n";
            $reportMessage .= "Bus: {$bus_number}\n";
            $reportMessage .= "Route: {$route_name}\n";
            $reportMessage .= "Total Students: {$total_students}\n";
            $reportMessage .= "Present: {$present_count}\n";
            $reportMessage .= "Absent: {$absent_count}\n";
            $reportMessage .= "Attendance: " . round(($present_count / $total_students) * 100, 2) . "%\n";
            if (!empty($remarks)) {
                $reportMessage .= "\nRemarks: {$remarks}";
            }
            
            foreach ($admins as $admin) {
                $messagesCollection->insertOne([
                    'sender_id' => $_SESSION['user_id'],
                    'sender_name' => $_SESSION['username'],
                    'sender_role' => 'Transport In-charge',
                    'recipient_id' => (string)$admin['_id'],
                    'recipient_name' => $admin['username'],
                    'recipient_role' => 'Admin',
                    'subject' => "Student Report - {$bus_number} - {$date}",
                    'message' => $reportMessage,
                    'read' => false,
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'sent_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Student report submitted successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
    }
    
} catch (Exception $e) {
    error_log("Student report error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
}
?>