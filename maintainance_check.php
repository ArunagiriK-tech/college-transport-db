<?php
require 'config.php';

$buses = $busesCollection->find([]);
$now = new DateTime();
foreach ($buses as $bus) {
    $serviceDate = new DateTime($bus['serviceDate'] ?? date('Y-m-d'));
    $diff = $now->diff($serviceDate)->days;
    if ($diff > 90) {
        $exists = $notificationsCollection->findOne([
            'message' => ['$regex' => $bus['busNumber']]
        ]);
        if (!$exists) {
            $notificationsCollection->insertOne([
                'message' => "🧰 Bus {$bus['busNumber']} service overdue ($diff days)",
                'date' => date('Y-m-d H:i:s')
            ]);
        }
    }
}
echo "Maintenance check completed";
