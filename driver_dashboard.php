<?php
session_start();
require 'config.php';

// Protect page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'driver') {
  header("Location: login.php");
  exit;
}

$driverName = $_SESSION['username'];
$driver = $driversCollection->findOne(['name' => $driverName]);
$busId = $driver['busId'] ?? null;
$routeName = 'Not Assigned';

// Fetch bus and route info
if ($busId) {
  $bus = $busesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($busId)]);
  if ($bus && isset($bus['routeId'])) {
    $route = $routesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($bus['routeId'])]);
    $routeName = $route['routeName'] ?? 'N/A';
  }
}

$tripCount = $driver['tripCount'] ?? 0;
$status = $driver['status'] ?? 'available';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Driver Dashboard</title>
<link rel="stylesheet" href="style.css">
<style>
.driver-card {
  background: #fff;
  max-width: 700px;
  margin: 40px auto;
  padding: 40px;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(0,0,0,0.1);
}
.driver-card h2 {
  text-align: center;
  margin-bottom: 20px;
}
.status-box {
  display: flex;
  justify-content: space-around;
  align-items: center;
  margin-top: 20px;
}
.status-box select {
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
}
button.update-btn {
  background: #4C6EF5;
  color: white;
  border: none;
  padding: 10px 18px;
  border-radius: 6px;
  cursor: pointer;
}
button.update-btn:hover {
  background: #364fc7;
}
.info-line { margin: 10px 0; }
.alert {
  background: #fff3cd;
  border: 1px solid #ffeeba;
  padding: 12px;
  border-radius: 6px;
  margin-top: 20px;
  color: #856404;
}
</style>
</head>
<body>

<div class="driver-card">
  <h2>👨‍✈️ Driver Dashboard</h2>

  <div class="info-line"><strong>Driver Name:</strong> <?= htmlspecialchars($driverName) ?></div>
  <div class="info-line"><strong>Assigned Bus:</strong> <?= htmlspecialchars($bus['busNumber'] ?? 'Not Assigned') ?></div>
  <div class="info-line"><strong>Route:</strong> <?= htmlspecialchars($routeName) ?></div>
  <div class="info-line"><strong>Trips Completed:</strong> <?= htmlspecialchars($tripCount) ?></div>

  <div class="status-box">
    <label for="status">Current Status:</label>
    <select id="status">
      <option value="available" <?= $status==='available'?'selected':'' ?>>Available</option>
      <option value="on_trip" <?= $status==='on_trip'?'selected':'' ?>>On Trip</option>
      <option value="on_leave" <?= $status==='on_leave'?'selected':'' ?>>On Leave</option>
      <option value="maintenance" <?= $status==='maintenance'?'selected':'' ?>>Under Maintenance</option>
    </select>
    <button class="update-btn" onclick="updateStatus()">Update</button>
  </div>

  <div id="alert-box" class="alert" style="display:none;"></div>
</div>

<script>
async function updateStatus() {
  const status = document.getElementById('status').value;
  try {
    const res = await fetch('update_driver_status.php', {
      method: 'POST',
      body: new URLSearchParams({status})
    });
    const data = await res.json();
    if (data.success) {
      showAlert('✅ Status updated successfully!');
    } else {
      showAlert('❌ Failed to update status: ' + (data.error || 'Unknown error'));
    }
  } catch (err) {
    showAlert('⚠️ Error connecting to server.');
    console.error(err);
  }
}

function showAlert(msg) {
  const box = document.getElementById('alert-box');
  box.textContent = msg;
  box.style.display = 'block';
  setTimeout(()=> box.style.display='none', 3000);
}
</script>

</body>
</html>
