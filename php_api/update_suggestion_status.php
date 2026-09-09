<?php
// update_suggestion_status.php - Admin updates suggestion status
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Admin')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $suggestion_id = $_POST['suggestion_id'] ?? '';
    $status = sanitize($_POST['status'] ?? ''); // Pending, Reviewed, Implemented, Rejected
    $admin_remarks = sanitize($_POST['admin_remarks'] ?? '');
    
    if (empty($suggestion_id) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Suggestion ID and status are required']);
        exit;
    }
    
    $suggestionsCollection = $db->suggestions;
    
    $result = $suggestionsCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($suggestion_id)],
        ['$set' => [
            'status' => $status,
            'admin_remarks' => $admin_remarks,
            'reviewed_by' => $_SESSION['username'],
            'reviewed_at' => new MongoDB\BSON\UTCDateTime()
        ]]
    );
    
    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Suggestion status updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
    
} catch (Exception $e) {
    error_log("Update suggestion error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update suggestion']);
}
?>