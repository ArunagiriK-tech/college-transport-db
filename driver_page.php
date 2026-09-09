<?php
// driver_page.php - Driver Dashboard
require_once 'config.php';

// Check if user is logged in and is Driver
if (!isLoggedIn() || !hasRole('Driver')) {
    header("Location: index.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
$driver_id = $_SESSION['driver_id'] ?? null;

// Get greeting based on time
$hour = date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good Afternoon";
} elseif ($hour >= 17 && $hour < 21) {
    $greeting = "Good Evening";
} else {
    $greeting = "Good Night";
}

// Get driver details from users collection
try {
    $user = $usersCollection->findOne(['username' => $username]);
    $licenseNumber = $user['licenseNumber'] ?? 'Not Provided';
    
    // Find driver in drivers collection
    $driver = null;
    if ($licenseNumber !== 'Not Provided') {
        $driver = $driversCollection->findOne(['license_details' => $licenseNumber]);
    }
    
    // Get allocation details for this driver
    $allocation = null;
    $busDetails = null;
    $routeDetails = null;
    
    if ($driver) {
        $pipeline = [
            ['$match' => ['driver_id' => $driver['_id']]],
            [
                '$lookup' => [
                    'from' => 'buses',
                    'localField' => 'bus_id',
                    'foreignField' => '_id',
                    'as' => 'busInfo'
                ]
            ],
            [
                '$lookup' => [
                    'from' => 'routes',
                    'localField' => 'route_id',
                    'foreignField' => '_id',
                    'as' => 'routeInfo'
                ]
            ],
            [
                '$lookup' => [
                    'from' => 'app_users',
                    'localField' => 'incharge_id',
                    'foreignField' => '_id',
                    'as' => 'inchargeInfo'
                ]
            ],
            ['$unwind' => ['path' => '$busInfo', 'preserveNullAndEmptyArrays' => true]],
            ['$unwind' => ['path' => '$routeInfo', 'preserveNullAndEmptyArrays' => true]],
            ['$unwind' => ['path' => '$inchargeInfo', 'preserveNullAndEmptyArrays' => true]]
        ];
        
        $cursor = $allocationsCollection->aggregate($pipeline);
        $allocations = iterator_to_array($cursor);
        $allocation = $allocations[0] ?? null;
        
        if ($allocation) {
            $busDetails = $allocation['busInfo'] ?? null;
            $routeDetails = $allocation['routeInfo'] ?? null;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching driver details: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="dashboard-body">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1><i class="fas fa-bus"></i> CTMS</h1>
            <p class="sidebar-subtitle">Driver Panel</p>
        </div>
        <nav class="sidebar-nav">
            <button class="nav-btn active" data-target="overview-section">
                <i class="fas fa-tachometer-alt"></i> 
                <span>Overview</span>
            </button>
            <button class="nav-btn" data-target="assignment-section">
                <i class="fas fa-tasks"></i> 
                <span>My Assignment</span>
            </button>
            <button class="nav-btn" data-target="route-section">
                <i class="fas fa-route"></i> 
                <span>Route Details</span>
            </button>
            <button class="nav-btn" data-target="status-section">
                <i class="fas fa-info-circle"></i> 
                <span>Update Status</span>
            </button>
            <button class="nav-btn" data-target="gps-section">
                <i class="fas fa-map-marker-alt"></i> 
                <span>GPS Location</span>
            </button>
            <button class="nav-btn" data-target="notifications-section" id="notification-btn-driver">
                <i class="fas fa-bell"></i> 
                <span>Notifications</span>
                <span class="notification-badge" id="notification-badge-driver" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="alert-section">
                <i class="fas fa-exclamation-circle"></i> 
                <span>Send Alert</span>
            </button>
            <button class="nav-btn" data-target="reports-section">
                <i class="fas fa-file-alt"></i> 
                <span>Daily Report</span>
            </button>
            <button class="nav-btn" data-target="profile-section">
                <i class="fas fa-user-circle"></i> 
                <span>My Profile</span>
            </button>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content">
        <!-- Header -->
        <header class="dashboard-header">
            <div class="header-content">
                <h2><?= $greeting ?>, <strong><?= $username ?></strong>!</h2>
                <div class="header-info">
                    <span class="badge-info"><i class="fas fa-id-card"></i> Driver</span>
                    <?php if ($busDetails): ?>
                        <span class="badge-info"><i class="fas fa-bus"></i> <?= $busDetails['bus_number'] ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            
            <!-- Overview Section -->
            <section id="overview-section" class="section active">
                <h2>Dashboard Overview</h2>
                
                <?php if (!$allocation): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>No Assignment Yet</strong>
                        <p>You have not been assigned to any bus yet. Please contact the transport in-charge.</p>
                    </div>
                <?php else: ?>
                    <div class="stats-grid">
                        <?php if ($busDetails): ?>
                        <div class="stat-card">
                            <div class="stat-icon bus-icon">
                                <i class="fas fa-bus"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $busDetails['bus_number'] ?></h3>
                                <p>Assigned Bus</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon status-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $busDetails['status'] ?? 'Unknown' ?></h3>
                                <p>Bus Status</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon capacity-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $busDetails['capacity'] ?? 'N/A' ?></h3>
                                <p>Seating Capacity</p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($routeDetails): ?>
                        <div class="stat-card">
                            <div class="stat-icon route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $routeDetails['student_count'] ?? 0 ?></h3>
                                <p>Students on Route</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-cards-grid">
                        <div class="info-card">
                            <h3><i class="fas fa-clipboard-check"></i> Your Responsibilities</h3>
                            <ul>
                                <li>Ensure the bus is in good working condition before starting</li>
                                <li>Follow the assigned route and schedule strictly</li>
                                <li>Report any breakdowns immediately</li>
                                <li>Update GPS location regularly</li>
                                <li>Maintain cleanliness and safety standards</li>
                                <li>Keep in touch with transport in-charge</li>
                            </ul>
                        </div>
                        
                        <div class="info-card">
                            <h3><i class="fas fa-phone-alt"></i> Emergency Contacts</h3>
                            <ul>
                                <li><strong>Transport Office:</strong> +91-XXXXXXXXXX</li>
                                <li><strong>Security:</strong> +91-XXXXXXXXXX</li>
                                <?php if ($allocation && isset($allocation['inchargeInfo'])): ?>
                                <li><strong>In-charge (<?= $allocation['inchargeInfo']['username'] ?>):</strong> +91-XXXXXXXXXX</li>
                                <?php endif; ?>
                                <li><strong>Emergency:</strong> 108</li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Assignment Section -->
            <section id="assignment-section" class="section">
                <h2><i class="fas fa-tasks"></i> My Assignment Details</h2>
                
                <?php if ($allocation): ?>
                    <div class="card">
                        <h3>Current Assignment</h3>
                        
                        <?php if ($busDetails): ?>
                        <div class="assignment-block">
                            <h4><i class="fas fa-bus"></i> Bus Information</h4>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>Bus Number:</label>
                                    <strong><?= $busDetails['bus_number'] ?></strong>
                                </div>
                                <div class="detail-item">
                                    <label>Capacity:</label>
                                    <strong><?= $busDetails['capacity'] ?> seats</strong>
                                </div>
                                <div class="detail-item">
                                    <label>Status:</label>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $busDetails['status'])) ?>">
                                        <?= $busDetails['status'] ?>
                                    </span>
                                </div>
                                <div class="detail-item">
                                    <label>Last Service:</label>
                                    <strong><?= $busDetails['last_service_date'] ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($routeDetails): ?>
                        <div class="assignment-block">
                            <h4><i class="fas fa-route"></i> Route Information</h4>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>Route Name:</label>
                                    <strong><?= $routeDetails['route_name'] ?></strong>
                                </div>
                                <div class="detail-item">
                                    <label>Students:</label>
                                    <strong><?= $routeDetails['student_count'] ?> students</strong>
                                </div>
                                <div class="detail-item full-width">
                                    <label>Route Coverage:</label>
                                    <p class="route-coverage"><?= nl2br(htmlspecialchars($routeDetails['area_coverage'])) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($allocation && isset($allocation['inchargeInfo'])): ?>
                        <div class="assignment-block">
                            <h4><i class="fas fa-user-shield"></i> Transport In-charge</h4>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label>Name:</label>
                                    <strong><?= $allocation['inchargeInfo']['username'] ?? 'N/A' ?></strong>
                                </div>
                                <div class="detail-item">
                                    <label>Department:</label>
                                    <strong><?= $allocation['inchargeInfo']['department'] ?? 'N/A' ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No assignment details available. Please contact the administrator.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Route Section -->
            <section id="route-section" class="section">
                <h2><i class="fas fa-route"></i> Today's Route</h2>
                
                <?php if ($routeDetails): ?>
                    <div class="card">
                        <div class="route-header">
                            <h3><?= $routeDetails['route_name'] ?></h3>
                            <span class="badge"><?= $routeDetails['student_count'] ?> Students</span>
                        </div>
                        
                        <div class="route-stops">
                            <h4>Route Coverage & Stops:</h4>
                            <div class="stops-list">
                                <?php
                                $stops = explode("\n", $routeDetails['area_coverage']);
                                foreach ($stops as $index => $stop):
                                    $stop = trim($stop);
                                    if (!empty($stop)):
                                ?>
                                <div class="stop-item">
                                    <span class="stop-number"><?= $index + 1 ?></span>
                                    <span class="stop-name"><?= htmlspecialchars($stop) ?></span>
                                </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </div>
                        
                        <?php if ($busDetails && $routeDetails['student_count'] > $busDetails['capacity']): ?>
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Capacity Notice:</strong>
                            <p>Route has <?= $routeDetails['student_count'] ?> students but bus capacity is <?= $busDetails['capacity'] ?>. Please coordinate with in-charge.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No route assigned yet.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Status Update Section -->
            <section id="status-section" class="section">
                <h2><i class="fas fa-info-circle"></i> Update Bus Status</h2>
                
                <?php if ($busDetails): ?>
                    <div class="card">
                        <h3>Current Status: 
                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $busDetails['status'])) ?>">
                                <?= $busDetails['status'] ?>
                            </span>
                        </h3>
                        
                        <form id="status-update-form" class="status-form">
                            <input type="hidden" name="bus_id" value="<?= $busDetails['_id'] ?>">
                            
                            <div class="form-group">
                                <label for="status">Update Status:</label>
                                <select name="status" id="status" required>
                                    <option value="">-- Select Status --</option>
                                    <option value="Available">Available</option>
                                    <option value="On Duty">On Duty</option>
                                    <option value="Under Maintenance">Under Maintenance</option>
                                    <option value="Breakdown">Breakdown</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                        </form>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i>
                            <strong>Important:</strong> Please update status when:
                            <ul>
                                <li>Starting your duty (On Duty)</li>
                                <li>Bus breaks down (Breakdown) - Transport office will be notified</li>
                                <li>Bus needs maintenance (Under Maintenance)</li>
                                <li>Completing duty (Available)</li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No bus assigned to update status.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- GPS Section -->
            <section id="gps-section" class="section">
                <h2><i class="fas fa-map-marker-alt"></i> GPS Location</h2>
                
                <?php if ($busDetails): ?>
                    <div class="card">
                        <h3>Share Your Location</h3>
                        <p>Share your current location to help track the bus in real-time.</p>
                        
                        <button id="share-location-btn" class="btn-primary btn-large">
                            <i class="fas fa-location-arrow"></i> Share My Location
                        </button>
                        
                        <div id="location-status" class="location-status" style="display: none;">
                            <p id="location-message"></p>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Your browser will ask for permission to access your location. 
                            This helps the transport office and in-charge track the bus in real-time.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No bus assigned for GPS tracking.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Notifications Section -->
            <section id="notifications-section" class="section">
                <h2><i class="fas fa-bell"></i> Notifications</h2>
                <div class="notification-container">
                    <ul id="notification-list-driver" class="notification-list">
                        <li class="loading">Loading notifications...</li>
                    </ul>
                </div>
            </section>

        </div>
    </main>
    
    <!-- Scripts -->
    <script>
        // Driver specific JavaScript
        const assignedBusNumber = '<?= $busDetails['bus_number'] ?? '' ?>';
        const assignedBusId = '<?= $busDetails['_id'] ?? '' ?>';
        
        // Navigation
        function setupDriverNavigation() {
            const menuButtons = document.querySelectorAll('.sidebar nav button, .sidebar nav .nav-btn');
            
            menuButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    menuButtons.forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.content-body .section').forEach(sec => sec.classList.remove('active'));
                    
                    btn.classList.add('active');
                    const targetSection = document.getElementById(btn.dataset.target);
                    if (targetSection) {
                        targetSection.classList.add('active');
                    }
                });
            });
        }
        
        // Status Update Form
        document.getElementById('status-update-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            
            try {
                const response = await fetch('php_api/update_bus_status.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Status updated successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to update status', 'error');
                }
            } catch (error) {
                console.error('Error updating status:', error);
                showToast('Error updating status', 'error');
            }
        });      
        
        // GPS Location Sharing
        document.getElementById('share-location-btn')?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                showToast('Geolocation is not supported by your browser', 'error');
                return;
            }
            
            const statusDiv = document.getElementById('location-status');
            const messageEl = document.getElementById('location-message');
            
            statusDiv.style.display = 'block';
            messageEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting your location...';
            
            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    try {
                        const response = await fetch('php_api/gps_update.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `bus_number=${assignedBusNumber}&lat=${lat}&lng=${lng}&status=On Duty`
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            messageEl.innerHTML = '<i class="fas fa-check-circle" style="color: green;"></i> Location shared successfully!';
                            showToast('Location shared successfully!', 'success');
                        } else {
                            messageEl.innerHTML = '<i class="fas fa-times-circle" style="color: red;"></i> Failed to share location';
                            showToast(result.message || 'Failed to share location', 'error');
                        }
                    } catch (error) {
                        console.error('Error sharing location:', error);
                        messageEl.innerHTML = '<i class="fas fa-times-circle" style="color: red;"></i> Error sharing location';
                        showToast('Error sharing location', 'error');
                    }
                },
                (error) => {
                    let errorMsg = 'Unable to get location';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg = 'Location permission denied. Please enable location access.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg = 'Location information unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMsg = 'Location request timed out.';
                            break;
                    }
                    messageEl.innerHTML = `<i class="fas fa-times-circle" style="color: red;"></i> ${errorMsg}`;
                    showToast(errorMsg, 'error');
                }
            );
        });
        
        // Load notifications
        async function loadDriverNotifications() {
            const list = document.getElementById('notification-list-driver');
            const badge = document.getElementById('notification-badge-driver');
            if (!list) return;
            
            try {
                const response = await fetch('php_api/get_notifications.php');
                const notifications = await response.json();
                
                list.innerHTML = '';
                
                if (!notifications || notifications.length === 0) {
                    list.innerHTML = '<li class="no-notifications"><i class="fas fa-check-circle"></i> No new notifications</li>';
                    if (badge) badge.style.display = 'none';
                    return;
                }
                
                // Update badge
                if (badge) {
                    badge.textContent = notifications.length;
                    badge.style.display = 'inline-block';
                }
                
                notifications.forEach(note => {
                    const noteClass = note.message.includes('breakdown') || note.message.includes('maintenance') ? 'notification-warning' : '';
                    list.innerHTML += `
                        <li class="notification-item ${noteClass}">
                            <div class="notification-content">
                                <span class="notification-time">${note.timestamp}</span>
                                <p class="notification-message">${note.message}</p>
                            </div>
                        </li>
                    `;
                });
            } catch (error) {
                console.error('Error loading notifications:', error);
                list.innerHTML = '<li class="error">Failed to load notifications</li>';
            }
        }
        
        // Toast notification
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            setupDriverNavigation();
            loadDriverNotifications();
            
            // Auto-refresh notifications every 30 seconds
            setInterval(loadDriverNotifications, 30000);
        });
    </script>
    <!-- Send Alert Section -->
    <section id="alert-section" class="section">
        <h2><i class="fas fa-exclamation-circle"></i> Send Alert to Admin</h2>
        
        <div class="card">
            <form id="send-alert-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="alert-type">Alert Type *</label>
                        <select id="alert-type" name="alert_type" required>
                            <option value="">-- Select Type --</option>
                            <option value="Breakdown">🚨 Breakdown</option>
                            <option value="Emergency">🆘 Emergency</option>
                            <option value="Issue">⚠️ Issue</option>
                            <option value="Report">📋 Report</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="alert-bus">Bus Number</label>
                        <input type="text" id="alert-bus" name="bus_number" value="<?= $busDetails['bus_number'] ?? '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="alert-location">Current Location</label>
                    <input type="text" id="alert-location" name="location" placeholder="Enter current location">
                </div>
                <div class="form-group">
                    <label for="alert-subject">Subject *</label>
                    <input type="text" id="alert-subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="alert-message">Details *</label>
                    <textarea id="alert-message" name="message" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="send_sms" value="1" checked>
                        Send SMS to Admin (Emergency)
                    </label>
                </div>
                <button type="submit" class="btn-primary btn-large">
                    <i class="fas fa-paper-plane"></i> Send Alert to Admin
                </button>
            </form>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>When to Send Alerts:</strong>
            <ul>
                <li><strong>Breakdown:</strong> Bus mechanical failure</li>
                <li><strong>Emergency:</strong> Accidents, medical emergencies</li>
                <li><strong>Issue:</strong> Route problems, delays</li>
                <li><strong>Report:</strong> General updates</li>
            </ul>
        </div>
    </section>

    <!-- Driver Reports Section -->
    <section id="reports-section" class="section">
        <h2><i class="fas fa-file-alt"></i> Submit Daily Report</h2>
        
        <div class="card">
            <form id="driver-report-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="report-bus">Bus Number *</label>
                        <input type="text" id="report-bus" name="bus_number" value="<?= $busDetails['bus_number'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="report-date">Date *</label>
                        <input type="date" id="report-date" name="date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="start-km">Start KM Reading *</label>
                        <input type="number" id="start-km" name="start_km" required>
                    </div>
                    <div class="form-group">
                        <label for="end-km">End KM Reading *</label>
                        <input type="number" id="end-km" name="end_km" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="fuel-consumed">Fuel Consumed</label>
                        <input type="text" id="fuel-consumed" name="fuel_consumed" placeholder="e.g., 25 liters">
                    </div>
                    <div class="form-group">
                        <label for="students-transported">Students Transported *</label>
                        <input type="number" id="students-transported" name="students_transported" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="trips-completed">Trips Completed *</label>
                        <input type="number" id="trips-completed" name="trips_completed" required>
                    </div>
                    <div class="form-group">
                        <label for="maintenance-needed">Maintenance Needed?</label>
                        <select id="maintenance-needed" name="maintenance_needed">
                            <option value="No">No</option>
                            <option value="Minor">Minor</option>
                            <option value="Major">Major</option>
                            <option value="Urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="issues-faced">Issues Faced</label>
                    <textarea id="issues-faced" name="issues_faced" rows="3" placeholder="Describe any issues...">None</textarea>
                </div>
                <div class="form-group">
                    <label for="remarks">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="send_to_admin" value="1" checked>
                        Send report to Admin
                    </label>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Report
                </button>
            </form>
        </div>
    </section>

    <script>
    // Send Alert Form
    document.getElementById('send-alert-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const button = e.target.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;
        
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        
        try {
            const response = await fetch('php_api/send_alert.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast(result.message, 'success');
                e.target.reset();
            } else {
                showToast(result?.message || 'Failed to send alert', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to send alert', 'error');
        } finally {
            button.disabled = false;
            button.innerHTML = originalText;
        }
    });

    // Driver Report Form
    document.getElementById('driver-report-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const button = e.target.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;
        
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        
        try {
            const response = await fetch('php_api/generate_driver_report.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Report submitted successfully', 'success');
                e.target.reset();
                document.getElementById('report-date').value = new Date().toISOString().split('T')[0];
            } else {
                showToast(result?.message || 'Failed to submit report', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to submit report', 'error');
        } finally {
            button.disabled = false;
            button.innerHTML = originalText;
        }
    });

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    </script>

</body>
</html>