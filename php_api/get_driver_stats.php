// ============================================
// FILE 1: php_api/get_driver_stats.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Driver')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $busNumber = $_GET['bus'] ?? '';
    
    if (!$busNumber) {
        echo json_encode(['success' => false, 'message' => 'No bus number provided']);
        exit;
    }
    
    // Get bus status
    $bus = $busesCollection->findOne(['bus_number' => $busNumber]);
    $busStatus = $bus['status'] ?? 'Unknown';
    
    // Count students on this bus
    $studentCount = $usersCollection->countDocuments([
        'user_role' => 'Student',
        'busNumber' => $busNumber
    ]);
    
    echo json_encode([
        'success' => true,
        'bus_status' => $busStatus,
        'student_count' => $studentCount
    ]);
} catch (Exception $e) {
    error_log("Get driver stats error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>