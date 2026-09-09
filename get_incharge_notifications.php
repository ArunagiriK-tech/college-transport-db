<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'incharge') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$busNumber = $_SESSION['user']['busNumber'] ?? '';

try {
    $notifications = $notificationsCollection->find(['busNumber' => $busNumber]);
    $result = [];
    foreach ($notifications as $n) {
        $result[] = iterator_to_array($n);
    }
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
