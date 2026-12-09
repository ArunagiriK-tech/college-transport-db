<?php
// Development and production error settings
error_reporting(E_ALL);

$appDebug = filter_var(
    getenv('APP_DEBUG') ?: 'false',
    FILTER_VALIDATE_BOOLEAN
);

ini_set('display_errors', $appDebug ? '1' : '0');

// Load Composer dependencies
require_once __DIR__ . '/vendor/autoload.php';

try {
    // MongoDB connection (environment variable or local default)
    $mongoUri = getenv('MONGODB_URI') ?: 'mongodb://localhost:27017';

    $client = new MongoDB\Client($mongoUri, [
        'connectTimeoutMS' => 5000,
        'serverSelectionTimeoutMS' => 5000
    ]);

    // Select the database
    $db = $client->college_transport_db;

    // Test connection
    $client->listDatabases();

} catch (MongoDB\Driver\Exception\Exception $e) {
    error_log('MongoDB connection failed: ' . $e->getMessage());

    http_response_code(500);

    die(
        $appDebug
            ? 'MongoDB Connection Error: ' . $e->getMessage()
            : 'A database connection error occurred.'
    );
}
// --- START SESSION ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define collection variables
$usersCollection = $db->app_users;
$busesCollection = $db->buses;
$driversCollection = $db->drivers;
$routesCollection = $db->routes;
$allocationsCollection = $db->allocations;
$notificationsCollection = $db->notifications;
$inchargesCollection = $db->incharges;
$gpsCollection = $db->gps_locations;

// Helper function to sanitize input
function sanitize($data) {
    if (is_string($data)) {
        return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
    }
    return $data;
}

// Check whether user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Format phone number
function formatPhone($phone) {
    if (empty($phone)) return null;

    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (substr($phone, 0, 1) === '0') {
        $phone = '91' . substr($phone, 1);
    }

    return '+' . $phone;
}

// Check whether phone number exists
function phoneExists($phone, $excludeUserId = null) {
    global $usersCollection;

    if (empty($phone)) return false;

    $query = ['phone' => $phone];

    if ($excludeUserId) {
        $query['_id'] = [
            '$ne' => new MongoDB\BSON\ObjectId($excludeUserId)
        ];
    }

    return $usersCollection->findOne($query) !== null;
}