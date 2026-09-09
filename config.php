<?php
// config.php for MongoDB

// Error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// This line includes the library you downloaded with Composer
require_once __DIR__ . '/vendor/autoload.php';

try {
    // --- MONGODB CONNECTION ---
    $client = new MongoDB\Client("mongodb://localhost:27017", [
        'connectTimeoutMS' => 5000,
        'serverSelectionTimeoutMS' => 5000
    ]);
    
    // Select the database
    $db = $client->college_transport_db;
    
    // Test connection
    $client->listDatabases();
    
} catch (MongoDB\Driver\Exception\Exception $e) {
    die("MongoDB Connection Error: " . $e->getMessage());
}

// --- START SESSION ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define collection variables for easy access in other files
$usersCollection = $db->app_users;
$busesCollection = $db->buses;
$driversCollection = $db->drivers;
$routesCollection = $db->routes;
$allocationsCollection = $db->allocations;
$notificationsCollection = $db->notifications;
$inchargesCollection = $db->incharges;
$gpsCollection = $db->gps_locations; // Added GPS collection

// Helper function to sanitize input
function sanitize($data) {
    if (is_string($data)) {
        return trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
    }
    return $data;
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Helper function to check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Helper function to format phone number (only if provided)
function formatPhone($phone) {
    if (empty($phone)) return null;
    
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 1) === '0') {
        $phone = '91' . substr($phone, 1);
    }
    if (substr($phone, 0, 1) !== '+') {
        $phone = '+' . $phone;
    }
    return $phone;
}

// Check if phone number exists (only if phone is provided)
function phoneExists($phone, $excludeUserId = null) {
    global $usersCollection;
    
    if (empty($phone)) return false;
    
    $query = ['phone' => $phone];
    if ($excludeUserId) {
        $query['_id'] = ['$ne' => new MongoDB\BSON\ObjectId($excludeUserId)];
    }
    return $usersCollection->findOne($query) !== null;
}
?>