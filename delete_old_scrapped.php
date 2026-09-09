<?php
// This is a utility script (cron job) to clean up old "scrapped" buses.
require 'config.php';

echo "Starting scrap cleanup...\n";

$busesCollection = $db->buses;
$notificationsCollection = $db->notifications;

// Define the threshold: 30 days ago
$threshold = new MongoDB\BSON\UTCDateTime((new DateTime('-30 days'))->getTimestamp() * 1000);

// Find buses with status 'Scrapped' and an 'updatedAt' timestamp older than 30 days
$query = [
    'status' => 'Scrapped',
    'updatedAt' => ['$lt' => $threshold]
];

$scrappedBuses = $busesCollection->find($query);

$deleteCount = 0;
foreach ($scrappedBuses as $bus) {
    $busesCollection->deleteOne(['_id' => $bus['_id']]);
    $notificationsCollection->insertOne([
        'type' => 'System',
        'message' => "Bus {$bus['bus_number']} was automatically removed 30 days after being scrapped.",
        'timestamp' => new MongoDB\BSON\UTCDateTime()
    ]);
    $deleteCount++;
}

echo "Scrap cleanup complete. Removed {$deleteCount} bus(es).\n";
?>