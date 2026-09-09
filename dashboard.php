<?php
session_start();
require 'config.php';

// If not logged in, redirect
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'Admin';

// Fetch live statistics
$busCount = $busesCollection->countDocuments();
$driverCount = $driversCollection->countDocuments();
$routeCount = $routesCollection->countDocuments();
$allocationCount = $allocationsCollection->countDocuments();
$notificationCount = $notificationsCollection->countDocuments(['status' => 'unread']);

$hour = date('H');
if ($hour < 12) $greeting = "Good Morning";
elseif ($hour < 18) $greeting = "Good Afternoon";
elseif ($hour < 22) $greeting = "Good Evening";
else $greeting = "Good Night";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Transport Dashboard</title>
<link rel="stylesheet" href="style.css">
<script defer src="script.js"></script>
</head>
<body>
<header>
  <h1>🚍 College Transport Management</h1>
  <div class="user-info">
    <span><?= $greeting ?>, <strong><?= htmlspecialchars($username) ?></strong> (<?= $role ?>)</span>
    <a href="logout.php" class="logout-btn">Logout</a>
  </div>
</header>

<div class="container dashboard-container">
  <h2>Dashboard Overview</h2>

  <div class="dashboard">
    <div class="card">
      <h3>Buses</h3>
      <p><?= $busCount ?></p>
    </div>

    <div class="card">
      <h3>Drivers</h3>
      <p><?= $driverCount ?></p>
    </div>

    <div class="card">
      <h3>Routes</h3>
      <p><?= $routeCount ?></p>
    </div>

    <div class="card">
      <h3>Allocations</h3>
      <p><?= $allocationCount ?></p>
    </div>

    <div class="card">
      <h3>Notifications</h3>
      <p><?= $notificationCount ?></p>
    </div>
  </div>

  <div class="nav-links">
    <button onclick="window.location.href='admin_page.php'">Manage System</button>
    <button onclick="window.location.href='get_notifications.php'">View Notifications</button>
  </div>
</div>
</body>
</html>
