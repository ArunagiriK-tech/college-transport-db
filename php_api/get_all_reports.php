<?php
// get_all_reports.php - Get all reports for admin dashboard
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $report_type = $_GET['type'] ?? 'all'; // all, driver, student, security
    $date = $_GET['date'] ?? '';
    
    $reports = [];
    
    // Get driver reports
    if ($report_type === 'all' || $report_type === 'driver') {
        $driverReportsCollection = $db->driver_reports;
        $query = empty($date) ? [] : ['date' => $date];
        $driverReports = $driverReportsCollection->find($query, ['sort' => ['created_at' => -1], 'limit' => 50]);
        
        foreach ($driverReports as $report) {
            $reports[] = [
                '_id' => (string)$report['_id'],
                'type' => 'Driver Report',
                'submitted_by' => $report['driver_name'] ?? 'Unknown',
                'bus_number' => $report['bus_number'] ?? 'N/A',
                'date' => $report['date'] ?? 'N/A',
                'km_traveled' => $report['km_traveled'] ?? 0,
                'submitted_at' => $report['submitted_at'] ?? 'N/A',
                'data' => $report
            ];
        }
    }
    
    // Get student reports
    if ($report_type === 'all' || $report_type === 'student') {
        $studentReportsCollection = $db->student_reports;
        $query = empty($date) ? [] : ['date' => $date];
        $studentReports = $studentReportsCollection->find($query, ['sort' => ['created_at' => -1], 'limit' => 50]);
        
        foreach ($studentReports as $report) {
            $reports[] = [
                '_id' => (string)$report['_id'],
                'type' => 'Student Report',
                'submitted_by' => $report['incharge_name'] ?? 'Unknown',
                'bus_number' => $report['bus_number'] ?? 'N/A',
                'date' => $report['date'] ?? 'N/A',
                'attendance' => $report['attendance_percentage'] ?? 0,
                'submitted_at' => $report['submitted_at'] ?? 'N/A',
                'data' => $report
            ];
        }
    }
    
    // Get security reports
    if ($report_type === 'all' || $report_type === 'security') {
        $securityReportsCollection = $db->security_reports;
        $query = empty($date) ? [] : ['date' => $date];
        $securityReports = $securityReportsCollection->find($query, ['sort' => ['created_at' => -1], 'limit' => 50]);
        
        foreach ($securityReports as $report) {
            $reports[] = [
                '_id' => (string)$report['_id'],
                'type' => 'Security Report',
                'submitted_by' => $report['generated_by'] ?? 'Unknown',
                'date' => $report['date'] ?? 'N/A',
                'buses_in_campus' => $report['buses_in_campus'] ?? 0,
                'total_km' => $report['total_km_traveled'] ?? 0,
                'submitted_at' => $report['generated_at'] ?? 'N/A',
                'data' => $report
            ];
        }
    }
    
    // Sort by date descending
    usort($reports, function($a, $b) {
        return strtotime($b['submitted_at']) - strtotime($a['submitted_at']);
    });
    
    echo json_encode($reports);
    
} catch (Exception $e) {
    error_log("Get reports error: " . $e->getMessage());
    echo json_encode([]);
}
?>