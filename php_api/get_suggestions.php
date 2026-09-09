<?php
// get_suggestions.php - Get all suggestions for admin
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode([]);
        exit;
    }
    
    $status = $_GET['status'] ?? 'all'; // all, Pending, Reviewed, Implemented
    
    $suggestionsCollection = $db->suggestions;
    
    $query = [];
    if ($status !== 'all') {
        $query['status'] = $status;
    }
    
    $cursor = $suggestionsCollection->find(
        $query,
        ['sort' => ['created_at' => -1], 'limit' => 100]
    );
    
    $suggestions = [];
    foreach ($cursor as $suggestion) {
        $suggestions[] = [
            '_id' => (string)$suggestion['_id'],
            'student_name' => $suggestion['student_name'] ?? 'Anonymous',
            'student_phone' => $suggestion['student_phone'] ?? 'N/A',
            'category' => $suggestion['category'] ?? 'General',
            'subject' => $suggestion['subject'] ?? '',
            'suggestion' => $suggestion['suggestion'] ?? '',
            'priority' => $suggestion['priority'] ?? 'Normal',
            'status' => $suggestion['status'] ?? 'Pending',
            'submitted_at' => $suggestion['submitted_at'] ?? 'N/A'
        ];
    }
    
    echo json_encode($suggestions);
    
} catch (Exception $e) {
    error_log("Get suggestions error: " . $e->getMessage());
    echo json_encode([]);
}
?>