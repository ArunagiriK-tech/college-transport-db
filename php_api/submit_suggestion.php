<?php
// submit_suggestion.php - Students submit suggestions to admin
require_once '../config.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn() || !hasRole('Student')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $category = sanitize($_POST['category'] ?? ''); // Route, Bus, Driver, General
    $subject = sanitize($_POST['subject'] ?? '');
    $suggestion = sanitize($_POST['suggestion'] ?? '');
    $priority = sanitize($_POST['priority'] ?? 'Normal'); // Low, Normal, High
    
    if (empty($subject) || empty($suggestion)) {
        echo json_encode(['success' => false, 'message' => 'Subject and suggestion are required']);
        exit;
    }
    
    $suggestionDoc = [
        'student_name' => $_SESSION['username'],
        'student_id' => $_SESSION['user_id'],
        'student_phone' => $_SESSION['phone'] ?? 'N/A',
        'category' => $category,
        'subject' => $subject,
        'suggestion' => $suggestion,
        'priority' => $priority,
        'status' => 'Pending',
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'submitted_at' => date('Y-m-d H:i:s')
    ];
    
    $suggestionsCollection = $db->suggestions;
    $result = $suggestionsCollection->insertOne($suggestionDoc);
    
    if ($result->getInsertedCount() > 0) {
        // Send message to admins
        $messagesCollection = $db->messages;
        $admins = $usersCollection->find(['user_role' => 'Admin']);
        
        $suggestionMessage = "NEW SUGGESTION\n\n";
        $suggestionMessage .= "From: {$_SESSION['username']}\n";
        $suggestionMessage .= "Category: {$category}\n";
        $suggestionMessage .= "Priority: {$priority}\n";
        $suggestionMessage .= "Subject: {$subject}\n\n";
        $suggestionMessage .= "Suggestion:\n{$suggestion}";
        
        foreach ($admins as $admin) {
            $messagesCollection->insertOne([
                'sender_id' => $_SESSION['user_id'],
                'sender_name' => $_SESSION['username'],
                'sender_role' => 'Student',
                'recipient_id' => (string)$admin['_id'],
                'recipient_name' => $admin['username'],
                'recipient_role' => 'Admin',
                'subject' => "Student Suggestion: {$subject}",
                'message' => $suggestionMessage,
                'read' => false,
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'sent_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Suggestion submitted successfully. Admin will review it soon.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit suggestion']);
    }
    
} catch (Exception $e) {
    error_log("Submit suggestion error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to submit suggestion']);
}
?>