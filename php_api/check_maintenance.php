<?php
// check_maintenance.php - Checks for buses needing maintenance
require_once '../config.php';

header('Content-Type: application/json');

try {
    // Calculate date 90 days ago
    $overdueDate = new DateTime();
    $overdueDate->modify('-90 days');
    $overdueTimestamp = $overdueDate->format('Y-m-d');
    
    // Find buses with last service date older than 90 days
    $query = ['last_service_date' => ['$lt' => $overdueTimestamp]];
    $cursor = $busesCollection->find($query);
    
    $maintenanceCount = 0;
    
    foreach ($cursor as $bus) {
        $lastServiceDate = new DateTime($bus['last_service_date']);
        $today = new DateTime();
        $daysSince = $today->diff($lastServiceDate)->days;
        
        $message = "🛠️ MAINTENANCE ALERT: Bus {$bus['bus_number']} requires service! Last serviced {$daysSince} days ago on {$bus['last_service_date']}.";
        
        // Check if similar notification already exists (within last 24 hours)
        $oneDayAgo = new DateTime('-24 hours');
        $existing = $notificationsCollection->findOne([
            'type' => 'maintenance_warning',
            'message' => ['$regex' => preg_quote($bus['bus_number'], '/')],
            'created_at' => ['$gte' => new MongoDB\BSON\UTCDateTime($oneDayAgo->getTimestamp() * 1000)]
        ]);
        
        if (!$existing) {
            $notificationsCollection->insertOne([
                'type' => 'maintenance_warning',
                'message' => $message,
                'timestamp' => date('Y-m-d H:i:s'),
                'created_at' => new MongoDB\BSON\UTCDateTime(),
                'read' => false,
                'bus_id' => $bus['_id'],
                'days_overdue' => $daysSince - 90
            ]);
            $maintenanceCount++;
        }
    }
    
    if ($maintenanceCount > 0) {
        echo json_encode([
            'success' => true, 
            'message' => "Found {$maintenanceCount} bus(es) needing maintenance",
            'count' => $maintenanceCount
        ]);
    } else {
        echo json_encode([
            'success' => true, 
            'message' => 'All buses are up to date with maintenance',
            'count' => 0
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error checking maintenance: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Maintenance check failed']);
}
?>