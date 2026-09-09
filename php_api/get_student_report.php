// ============================================
// FILE 8: php_api/get_student_report.php
// ============================================
<?php
require_once '../config.php';
header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Transport In-charge')) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
    $busNumber = $user['busNumber'] ?? null;
    
    if (!$busNumber) {
        echo json_encode(['success' => false, 'message' => 'No bus assigned']);
        exit;
    }
    
    $students = $usersCollection->find([
        'user_role' => 'Student',
        'busNumber' => $busNumber
    ]);
    
    $studentList = [];
    foreach ($students as $student) {
        $studentList[] = [
            'registration_number' => $student['registration_number'] ?? 'N/A',
            'full_name' => $student['full_name'] ?? $student['username'],
            'stop' => $student['stop'] ?? 'N/A',
            'phone_number' => $student['phone_number'] ?? 'N/A'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'students' => $studentList,
        'count' => count($studentList)
    ]);
} catch (Exception $e) {
    error_log("Get student report error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
