<?php
// incharge_page.php - Transport In-charge Dashboard (Matching Admin Design)
require_once 'config.php';

// Check if user is logged in and is Transport In-charge
if (!isLoggedIn() || !hasRole('Transport In-charge')) {
    header("Location: index.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
$user_id = $_SESSION['user_id'];

// Get In-charge's assigned bus
$inchargeData = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($user_id)]);
$assignedBus = $inchargeData['busNumber'] ?? null;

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In-charge Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
</head>
<body class="dashboard-body">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1><i class="fas fa-bus"></i> CTMS</h1>
            <p class="sidebar-subtitle">In-charge Panel</p>
        </div>
        <nav class="sidebar-nav">
            <button class="nav-btn active" data-target="dashboard-section">
                <i class="fas fa-tachometer-alt"></i> 
                <span>Overview</span>
            </button>
            <button class="nav-btn" data-target="my-bus-section">
                <i class="fas fa-bus"></i> 
                <span>My Bus</span>
            </button>
            <button class="nav-btn" data-target="driver-section">
                <i class="fas fa-id-card"></i> 
                <span>Driver Info</span>
            </button>
            <button class="nav-btn" data-target="route-section">
                <i class="fas fa-route"></i> 
                <span>Route Details</span>
            </button>
            <button class="nav-btn" data-target="reports-section">
                <i class="fas fa-file-alt"></i> 
                <span>Student Reports</span>
            </button>
            <button class="nav-btn" data-target="gps-section">
                <i class="fas fa-map-marker-alt"></i> 
                <span>Track Bus</span>
            </button>
            <button class="nav-btn" data-target="messages-section">
                <i class="fas fa-envelope"></i> 
                <span>Messages</span>
                <span class="notification-badge" id="messages-badge" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="profile-section">
                <i class="fas fa-user-circle"></i> 
                <span>My Profile</span>
            </button>
            <button class="nav-btn" data-target="users-section">
                <i class="fas fa-users"></i> 
                <span>Manage Users</span>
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
                <h2 id="greeting-text"><?= $greeting ?>, <strong><?= $username ?></strong>!</h2>
                <div class="header-actions">
                    <?php if ($assignedBus): ?>
                        <span class="badge-info">
                            <i class="fas fa-bus"></i> Bus: <?= htmlspecialchars($assignedBus) ?>
                        </span>
                    <?php endif; ?>
                    <button class="btn-icon" onclick="refreshInchargeData()" title="Refresh Data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            
            <!-- Dashboard Overview Section -->
            <section id="dashboard-section" class="section active">
                <h2>Dashboard Overview</h2>
                
                <?php if (!$assignedBus): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <strong>No Bus Assigned</strong>
                            <p>Please contact the administrator to assign a bus to your account.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon info-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="total-students">0</h3>
                                <p>Total Students</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon route-icon">
                                <i class="fas fa-map-marked-alt"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="total-stops">0</h3>
                                <p>Route Stops</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon status-icon">
                                <i class="fas fa-heartbeat"></i>
                            </div>
                            <div class="stat-content">
                                <h3 id="bus-status">Idle</h3>
                                <p>Bus Status</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dashboard-info">
                        <div class="info-card">
                            <h3><i class="fas fa-info-circle"></i> Quick Access</h3>
                            <ul>
                                <li>View and update your bus information</li>
                                <li>Manage driver details and contact</li>
                                <li>Check route stops and timings</li>
                                <li>Generate and share student reports</li>
                                <li>Track your bus in real-time</li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- My Bus Section -->
            <section id="my-bus-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-bus"></i> My Bus Information</h2>
                    <button class="btn-secondary" onclick="loadMyBusInfo()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div id="my-bus-content">
                    <p class="loading">Loading bus information...</p>
                </div>
            </section>

            <!-- Driver Info Section -->
            <section id="driver-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-id-card"></i> Driver Information</h2>
                    <button class="btn-secondary" onclick="loadDriverInfo()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div id="driver-content">
                    <p class="loading">Loading driver information...</p>
                </div>
            </section>

            <!-- Route Details Section -->
            <section id="route-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-route"></i> Route Details</h2>
                    <button class="btn-secondary" onclick="loadRouteDetails()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div id="route-content">
                    <p class="loading">Loading route details...</p>
                </div>
            </section>

            <!-- Student Reports Section -->
            <section id="reports-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-file-alt"></i> Student Reports</h2>
                    <div class="header-actions">
                        <button class="btn-secondary" onclick="generateStudentReport()">
                            <i class="fas fa-file-pdf"></i> Generate PDF
                        </button>
                        <button class="btn-secondary" onclick="shareReport()">
                            <i class="fas fa-share-alt"></i> Share Report
                        </button>
                    </div>
                </div>
                <div id="reports-content">
                    <div class="card">
                        <p style="text-align: center; color: #6b7280;">
                            <i class="fas fa-chart-bar" style="font-size: 3rem; color: #3b82f6; margin-bottom: 1rem; display: block;"></i>
                            Click "Generate PDF" to create student attendance report
                        </p>
                    </div>
                </div>
            </section>

            <!-- GPS Tracking Section -->
            <section id="gps-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-map-marker-alt"></i> Track My Bus</h2>
                    <div class="header-actions">
                        <button class="btn-secondary" onclick="refreshBusLocation()">
                            <i class="fas fa-sync-alt"></i> Refresh Location
                        </button>
                        <button class="btn-secondary" onclick="centerOnBus()">
                            <i class="fas fa-crosshairs"></i> Center on Bus
                        </button>
                    </div>
                </div>
                <div class="card">
                    <div class="map-status" id="map-status-incharge">
                        <p><i class="fas fa-info-circle"></i> Initializing map...</p>
                    </div>
                    <div id="map-incharge" style="height: 500px; border-radius: 8px; border: 1px solid #e5e7eb;"></div>
                    <p class="map-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Blue marker:</strong> Current bus location | Auto-refreshes every 30 seconds
                    </p>
                </div>
            </section>

            <!-- Messages Section -->
            <section id="messages-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-envelope"></i> Messages</h2>
                    <button class="btn-secondary" onclick="loadInchargeMessages()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <!-- Message Tabs -->
                <div class="tabs-container">
                    <button class="tab-btn active" data-tab="compose-tab-incharge">
                        <i class="fas fa-pen"></i> Compose
                    </button>
                    <button class="tab-btn" data-tab="inbox-tab-incharge">
                        <i class="fas fa-inbox"></i> Inbox
                        <span class="notification-badge" id="inbox-count-badge-incharge" style="display: none;">0</span>
                    </button>
                    <button class="tab-btn" data-tab="sent-tab-incharge">
                        <i class="fas fa-paper-plane"></i> Sent
                    </button>
                </div>
                
                <!-- Compose Tab -->
                <div id="compose-tab-incharge" class="tab-content active">
                    <div class="card">
                        <h3>Send Message</h3>
                        <form id="send-message-form-incharge" class="form-horizontal">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="recipient-role-incharge">Send To *</label>
                                    <select id="recipient-role-incharge" required onchange="loadMessageRecipients()">
                                        <option value="">-- Select Role --</option>
                                        <option value="Admin">Admin</option>
                                        <option value="Driver">Driver</option>
                                        <option value="Security">Security</option>
                                        <option value="Student">Student</option>
                                    </select>
                                </div>
                                <div class="form-group" id="user-select-group" style="display:none;">
                                    <label for="recipient-user-incharge">Select User *</label>
                                    <select id="recipient-user-incharge">
                                        <option value="">-- Select User --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="msg-subject-incharge">Subject *</label>
                                <input type="text" id="msg-subject-incharge" required>
                            </div>
                            <div class="form-group">
                                <label for="msg-message-incharge">Message *</label>
                                <textarea id="msg-message-incharge" rows="4" required></textarea>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Inbox Tab -->
                <div id="inbox-tab-incharge" class="tab-content">
                    <div class="card">
                        <h3>Inbox Messages</h3>
                        <div id="messages-inbox-incharge" class="messages-list">
                            <p class="loading">Loading messages...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Sent Tab -->
                <div id="sent-tab-incharge" class="tab-content">
                    <div class="card">
                        <h3>Sent Messages</h3>
                        <div id="messages-sent-incharge" class="messages-list">
                            <p class="loading">Loading sent messages...</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Profile Section -->
            <section id="profile-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-user-circle"></i> My Profile</h2>
                </div>
                
                <!-- Profile View Card -->
                <div class="card" id="profile-view-card-incharge">
                    <div class="profile-header">
                        <h3>Profile Information</h3>
                        <button class="btn-secondary" onclick="toggleInchargeProfileEdit()">
                            <i class="fas fa-edit"></i> Edit Profile
                        </button>
                    </div>
                    <div id="profile-info-display-incharge" class="profile-details">
                        <p class="loading">Loading profile...</p>
                    </div>
                </div>
                
                <!-- Profile Edit Card -->
                <div class="card" id="profile-edit-card-incharge" style="display: none;">
                    <div class="profile-header">
                        <h3>Edit Profile</h3>
                        <button class="btn-secondary" onclick="toggleInchargeProfileEdit()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                    <form id="profile-form-incharge" class="form-horizontal">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="profile-username-incharge">Full Name *</label>
                                <input type="text" id="profile-username-incharge" required>
                            </div>
                            <div class="form-group">
                                <label for="profile-phone-incharge">Phone Number (Optional)</label>
                                <input type="tel" id="profile-phone-incharge" pattern="[0-9]{10}" placeholder="9876543210">
                                <small>Optional: For SMS alerts</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current-password-incharge">Current Password (if changing)</label>
                                <input type="password" id="current-password-incharge" placeholder="Leave blank to keep current">
                            </div>
                            <div class="form-group">
                                <label for="new-password-incharge">New Password</label>
                                <input type="password" id="new-password-incharge" minlength="6" placeholder="Min 6 characters">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </section>

            <!-- Manage Users Section -->
            <section id="users-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> Manage Users</h2>
                    <button class="btn-secondary" onclick="loadInchargeUsers()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div class="card">
                    <div class="form-group">
                        <label for="role-filter-incharge">Filter by Role:</label>
                        <select id="role-filter-incharge" onchange="filterInchargeUsers()">
                            <option value="all">All Users</option>
                            <option value="Driver">Driver</option>
                            <option value="Security">Security</option>
                            <option value="Student">Student</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-container">
                    <table id="users-table-incharge" class="data-table sortable">
                        <thead>
                            <tr>
                                <th onclick="sortInchargeTable(0)">Name <i class="fas fa-sort"></i></th>
                                <th onclick="sortInchargeTable(1)">Phone <i class="fas fa-sort"></i></th>
                                <th onclick="sortInchargeTable(2)">Role <i class="fas fa-sort"></i></th>
                                <th onclick="sortInchargeTable(3)">Status <i class="fas fa-sort"></i></th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5" class="loading">Loading users...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>
                
    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="script.js"></script>
    
    <script>
    // ========== INCHARGE PAGE SPECIFIC JAVASCRIPT ==========
    
    let inchargeMap = null;
    let inchargeBusMarker = null;
    let inchargeAllUsers = [];
    let inchargeSortDirection = {};
    
    // Navigation Setup
    document.addEventListener('DOMContentLoaded', () => {
        setupInchargeNavigation();
        loadInchargeOverviewStats();
        loadInchargeProfile();
        
        // Tab navigation for messages
        const tabButtons = document.querySelectorAll('.tab-btn');
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                tabButtons.forEach(btn => btn.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
                
                button.classList.add('active');
                const tabId = button.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
                
                if (tabId === 'inbox-tab-incharge') {
                    loadInchargeInboxMessages();
                } else if (tabId === 'sent-tab-incharge') {
                    loadInchargeSentMessages();
                }
            });
        });
        
        // Load initial inbox
        loadInchargeInboxMessages();
    });
    
    function setupInchargeNavigation() {
        const menuButtons = document.querySelectorAll('.sidebar nav button');
        
        menuButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                menuButtons.forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.content-body .section').forEach(sec => sec.classList.remove('active'));
                
                btn.classList.add('active');
                const targetSection = document.getElementById(btn.dataset.target);
                if (targetSection) {
                    targetSection.classList.add('active');
                    
                    // Load section-specific data
                    if (btn.dataset.target === 'my-bus-section') loadMyBusInfo();
                    if (btn.dataset.target === 'driver-section') loadDriverInfo();
                    if (btn.dataset.target === 'route-section') loadRouteDetails();
                    if (btn.dataset.target === 'users-section') loadInchargeUsers();
                    if (btn.dataset.target === 'gps-section') {
                        setTimeout(initInchargeMap, 100);
                    }
                }
            });
        });
    }
    
    // Load Overview Stats
    async function loadInchargeOverviewStats() {
        try {
            const response = await fetch('php_api/get_incharge_stats.php');
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('total-students').textContent = data.total_students || 0;
                document.getElementById('total-stops').textContent = data.total_stops || 0;
                document.getElementById('bus-status').textContent = data.bus_status || 'Idle';
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }
    
    // Load My Bus Info
    async function loadMyBusInfo() {
        const content = document.getElementById('my-bus-content');
        content.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_my_bus.php');
            const data = await response.json();
            
            if (data.success && data.bus) {
                const bus = data.bus;
                content.innerHTML = `
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid #e5e7eb;">
                            <h3 style="margin: 0;"><i class="fas fa-bus"></i> ${bus.bus_number}</h3>
                            <button class="btn-secondary" onclick="editMyBus()">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>
                        <div class="detail-grid" id="bus-detail-view">
                            <div class="detail-item">
                                <label>Capacity:</label>
                                <strong>${bus.capacity} students</strong>
                            </div>
                            <div class="detail-item">
                                <label>Model:</label>
                                <strong>${bus.model || 'N/A'}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Registration:</label>
                                <strong>${bus.registration || 'N/A'}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Status:</label>
                                <span class="status-badge status-${bus.status.toLowerCase().replace(' ', '-')}">${bus.status}</span>
                            </div>
                        </div>
                        <form id="bus-edit-form" class="form-horizontal" style="display: none; margin-top: 1.5rem;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Capacity:</label>
                                    <input type="number" id="edit-bus-capacity" value="${bus.capacity}" required>
                                </div>
                                <div class="form-group">
                                    <label>Model:</label>
                                    <input type="text" id="edit-bus-model" value="${bus.model || ''}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Registration Number:</label>
                                <input type="text" id="edit-bus-registration" value="${bus.registration || ''}">
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button type="button" class="btn-primary" onclick="saveMyBus()">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="button" class="btn-secondary" onclick="cancelBusEdit()">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                `;
            } else {
                content.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i><div><strong>No Bus Assigned</strong><p>Please contact administrator</p></div></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            content.innerHTML = '<p class="error">Failed to load bus information</p>';
        }
    }
    
    function editMyBus() {
        document.getElementById('bus-detail-view').style.display = 'none';
        document.getElementById('bus-edit-form').style.display = 'block';
    }
    
    function cancelBusEdit() {
        document.getElementById('bus-detail-view').style.display = 'grid';
        document.getElementById('bus-edit-form').style.display = 'none';
    }
    
    async function saveMyBus() {
        const capacity = document.getElementById('edit-bus-capacity').value;
        const model = document.getElementById('edit-bus-model').value;
        const registration = document.getElementById('edit-bus-registration').value;
        
        try {
            const formData = new FormData();
            formData.append('capacity', capacity);
            formData.append('model', model);
            formData.append('registration', registration);
            
            const response = await fetch('php_api/update_my_bus.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Bus information updated successfully', 'success');
                loadMyBusInfo();
            } else {
                showToast(result.message || 'Failed to update', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error updating bus information', 'error');
        }
    }
    
    // Load Driver Info
    async function loadDriverInfo() {
        const content = document.getElementById('driver-content');
        content.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_my_driver.php');
            const data = await response.json();
            
            if (data.success && data.driver) {
                const driver = data.driver;
                content.innerHTML = `
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid #e5e7eb;">
                            <h3 style="margin: 0;"><i class="fas fa-user"></i> ${driver.full_name}</h3>
                            <button class="btn-secondary" onclick="editDriver()">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>
                        <div class="detail-grid" id="driver-detail-view">
                            <div class="detail-item">
                                <label>Username:</label>
                                <strong>${driver.username}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Email:</label>
                                <strong>${driver.email}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Phone:</label>
                                <strong>${driver.phone_number || 'N/A'}</strong>
                            </div>
                            <div class="detail-item">
                                <label>License:</label>
                                <strong>${driver.license_number || 'N/A'}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Experience:</label>
                                <strong>${driver.experience || 'N/A'} years</strong>
                            </div>
                            <div class="detail-item">
                                <label>Status:</label>
                                <span class="status-badge status-available">Active</span>
                            </div>
                        </div>
                        <form id="driver-edit-form" class="form-horizontal" style="display: none; margin-top: 1.5rem;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>License Number:</label>
                                    <input type="text" id="edit-driver-license" value="${driver.license_number || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Experience (years):</label>
                                    <input type="number" id="edit-driver-experience" value="${driver.experience || ''}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Phone Number:</label>
                                <input type="tel" id="edit-driver-phone" value="${driver.phone_number || ''}">
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button type="button" class="btn-primary" onclick="saveDriver()">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="button" class="btn-secondary" onclick="cancelDriverEdit()">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                `;
            } else {
                content.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i><div><strong>No Driver Assigned</strong><p>No driver is assigned to your bus</p></div></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            content.innerHTML = '<p class="error">Failed to load driver information</p>';
        }
    }
    
    function editDriver() {
        document.getElementById('driver-detail-view').style.display = 'none';
        document.getElementById('driver-edit-form').style.display = 'block';
    }
    
    function cancelDriverEdit() {
        document.getElementById('driver-detail-view').style.display = 'grid';
        document.getElementById('driver-edit-form').style.display = 'none';
    }
    
    async function saveDriver() {
        const license = document.getElementById('edit-driver-license').value;
        const experience = document.getElementById('edit-driver-experience').value;
        const phone = document.getElementById('edit-driver-phone').value;
        
        try {
            const formData = new FormData();
            formData.append('license', license);
            formData.append('experience', experience);
            formData.append('phone', phone);
            
            const response = await fetch('php_api/update_my_driver.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Driver information updated successfully', 'success');
                loadDriverInfo();
            } else {
                showToast(result.message || 'Failed to update', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error updating driver information', 'error');
        }
    }
    
    // Load Route Details
    async function loadRouteDetails() {
        const content = document.getElementById('route-content');
        content.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_my_route.php');
            const data = await response.json();
            
            if (data.success && data.route) {
                const route = data.route;
                content.innerHTML = `
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid #e5e7eb;">
                            <h3 style="margin: 0;"><i class="fas fa-route"></i> ${route.route_name}</h3>
                            <button class="btn-secondary" onclick="editRoute()">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </div>
                        <div class="detail-grid" id="route-detail-view">
                            <div class="detail-item">
                                <label>Start Point:</label>
                                <strong>${route.start_point}</strong>
                            </div>
                            <div class="detail-item">
                                <label>End Point:</label>
                                <strong>${route.end_point}</strong>
                            </div>
                            <div class="detail-item">
                                <label>Distance:</label>
                                <strong>${route.distance || 'N/A'} km</strong>
                            </div>
                            <div class="detail-item">
                                <label>Duration:</label>
                                <strong>${route.duration || 'N/A'} mins</strong>
                            </div>
                        </div>
                        <div class="route-stops" style="margin-top: 1.5rem;" id="route-stops-view">
                            <h4><i class="fas fa-map-pin"></i> Route Stops</h4>
                            <div class="stops-list">
                                ${route.stops && route.stops.length > 0 ? route.stops.map((stop, i) => `
                                    <div class="stop-item">
                                        <div class="stop-number">${i + 1}</div>
                                        <div class="stop-name">${stop.name} <span style="color: #6b7280; margin-left: 8px;">(${stop.time || 'N/A'})</span></div>
                                    </div>
                                `).join('') : '<p style="text-align: center; color: #6b7280;">No stops defined</p>'}
                            </div>
                        </div>
                        <form id="route-edit-form" class="form-horizontal" style="display: none; margin-top: 1.5rem;">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Distance (km):</label>
                                    <input type="number" step="0.1" id="edit-route-distance" value="${route.distance || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Duration (minutes):</label>
                                    <input type="number" id="edit-route-duration" value="${route.duration || ''}">
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button type="button" class="btn-primary" onclick="saveRoute()">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <button type="button" class="btn-secondary" onclick="cancelRouteEdit()">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                `;
            } else {
                content.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i><div><strong>No Route Assigned</strong><p>No route is assigned to your bus</p></div></div>';
            }
        } catch (error) {
            console.error('Error:', error);
            content.innerHTML = '<p class="error">Failed to load route details</p>';
        }
    }
    
    function editRoute() {
        document.getElementById('route-detail-view').style.display = 'none';
        document.getElementById('route-stops-view').style.display = 'none';
        document.getElementById('route-edit-form').style.display = 'block';
    }
    
    function cancelRouteEdit() {
        document.getElementById('route-detail-view').style.display = 'grid';
        document.getElementById('route-stops-view').style.display = 'block';
        document.getElementById('route-edit-form').style.display = 'none';
    }
    
    async function saveRoute() {
        const distance = document.getElementById('edit-route-distance').value;
        const duration = document.getElementById('edit-route-duration').value;
        
        try {
            const formData = new FormData();
            formData.append('distance', distance);
            formData.append('duration', duration);
            
            const response = await fetch('php_api/update_my_route.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Route details updated successfully', 'success');
                loadRouteDetails();
            } else {
                showToast(result.message || 'Failed to update', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error updating route details', 'error');
        }
    }
    
    // Generate Student Report
    async function generateStudentReport() {
        try {
            const response = await fetch('php_api/get_student_report.php');
            const data = await response.json();
            
            if (data.success && data.students) {
                const content = document.getElementById('reports-content');
                let html = `
                    <div class="card" id="report-printable">
                        <h3><i class="fas fa-file-alt"></i> Student Attendance Report</h3>
                        <p style="color: #6b7280; margin-bottom: 1.5rem;">
                            <strong>Generated:</strong> ${new Date().toLocaleString()} | 
                            <strong>Total Students:</strong> ${data.students.length}
                        </p>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Reg No</th>
                                        <th>Student Name</th>
                                        <th>Stop</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                `;
                
                data.students.forEach(student => {
                    html += `
                        <tr>
                            <td>${student.registration_number || 'N/A'}</td>
                            <td><strong>${student.full_name}</strong></td>
                            <td>${student.stop || 'N/A'}</td>
                            <td><span class="status-badge status-available">Active</span></td>
                        </tr>
                    `;
                });
                
                html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
                
                content.innerHTML = html;
                showToast('Report generated successfully', 'success');
            } else {
                showToast('No students found', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error generating report', 'error');
        }
    }
    
    // Share Report
    async function shareReport() {
        const reportElement = document.getElementById('report-printable');
        if (!reportElement) {
            showToast('Please generate report first', 'error');
            return;
        }
        
        try {
            const canvas = await html2canvas(reportElement);
            canvas.toBlob(async (blob) => {
                const file = new File([blob], 'student-report.png', { type: 'image/png' });
                
                if (navigator.share && navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        title: 'Student Report',
                        text: 'College Transport Student Report',
                        files: [file]
                    });
                    showToast('Report shared successfully', 'success');
                } else {
                    // Fallback: Download the image
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'student-report.png';
                    a.click();
                    URL.revokeObjectURL(url);
                    showToast('Report downloaded. Use your device share feature.', 'info');
                }
            });
        } catch (error) {
            console.error('Error:', error);
            showToast('Error sharing report', 'error');
        }
    }
    
    // GPS Tracking
    function initInchargeMap() {
        const mapEl = document.getElementById('map-incharge');
        if (!mapEl || inchargeMap) return;
        
        inchargeMap = L.map(mapEl).setView([20.5937, 78.9629], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(inchargeMap);
        
        updateInchargeBusLocation();
        setInterval(updateInchargeBusLocation, 30000);
    }
    
    async function updateInchargeBusLocation() {
        if (!inchargeMap) return;
        
        const statusDiv = document.getElementById('map-status-incharge');
        
        try {
            const response = await fetch('php_api/get_my_bus_location.php');
            const data = await response.json();
            
            if (data.success && data.location) {
                const { latitude, longitude } = data.location;
                
                if (inchargeBusMarker) {
                    inchargeBusMarker.setLatLng([latitude, longitude]);
                } else {
                    const busIcon = L.divIcon({
                        html: '<i class="fas fa-bus" style="color: #3b82f6; font-size: 24px;"></i>',
                        className: 'bus-marker',
                        iconSize: [30, 30]
                    });
                    
                    inchargeBusMarker = L.marker([latitude, longitude], { icon: busIcon })
                        .addTo(inchargeMap)
                        .bindPopup(`<b>Your Bus</b><br>Last updated: ${new Date().toLocaleTimeString()}`);
                }
                
                inchargeMap.setView([latitude, longitude], 13);
                
                if (statusDiv) {
                    statusDiv.innerHTML = '<p><i class="fas fa-check-circle"></i> Bus location updated</p>';
                }
            } else {
                if (statusDiv) {
                    statusDiv.innerHTML = '<p style="color: #f59e0b;"><i class="fas fa-exclamation-triangle"></i> No GPS data available</p>';
                }
            }
        } catch (error) {
            console.error('Error:', error);
            if (statusDiv) {
                statusDiv.innerHTML = '<p class="error"><i class="fas fa-exclamation-circle"></i> Failed to load location</p>';
            }
        }
    }
    
    function refreshBusLocation() {
        updateInchargeBusLocation();
        showToast('Location refreshed', 'success');
    }
    
    function centerOnBus() {
        if (inchargeBusMarker) {
            inchargeMap.setView(inchargeBusMarker.getLatLng(), 15);
        } else {
            showToast('Bus location not available', 'error');
        }
    }
    
    // Messages
    async function loadInchargeInboxMessages() {
        const inbox = document.getElementById('messages-inbox-incharge');
        inbox.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_messages.php?type=inbox');
            const messages = await response.json();
            
            inbox.innerHTML = '';
            
            if (!messages || messages.length === 0) {
                inbox.innerHTML = '<p class="no-data">No messages in inbox</p>';
                return;
            }
            
            const unreadCount = messages.filter(m => !m.read).length;
            const badge = document.getElementById('inbox-count-badge-incharge');
            if (badge) {
                badge.textContent = unreadCount;
                badge.style.display = unreadCount > 0 ? 'inline-block' : 'none';
            }
            
            messages.forEach(msg => {
                inbox.innerHTML += `
                    <div class="message-item ${msg.read ? '' : 'unread'}">
                        <div class="message-header">
                            <strong>${msg.sender_name}</strong>
                            <span class="message-time">${msg.sent_at}</span>
                        </div>
                        <div class="message-subject">${msg.subject}</div>
                        <div class="message-body">${msg.message}</div>
                        <div class="message-actions">
                            ${!msg.read ? `<button class="btn-sm btn-primary" onclick="markInchargeMessageRead('${msg._id}')">Mark as Read</button>` : ''}
                            <button class="btn-sm btn-danger" onclick="deleteInchargeMessage('${msg._id}', 'inbox')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
            });
        } catch (error) {
            console.error('Error:', error);
            inbox.innerHTML = '<p class="error">Failed to load messages</p>';
        }
    }
    
    async function loadInchargeSentMessages() {
        const sent = document.getElementById('messages-sent-incharge');
        sent.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_messages.php?type=sent');
            const messages = await response.json();
            
            sent.innerHTML = '';
            
            if (!messages || messages.length === 0) {
                sent.innerHTML = '<p class="no-data">No sent messages</p>';
                return;
            }
            
            messages.forEach(msg => {
                sent.innerHTML += `
                    <div class="message-item">
                        <div class="message-header">
                            <strong>To: ${msg.recipient_name}</strong>
                            <span class="message-time">${msg.sent_at}</span>
                        </div>
                        <div class="message-subject">${msg.subject}</div>
                        <div class="message-body">${msg.message}</div>
                        <div class="message-actions">
                            <button class="btn-sm btn-danger" onclick="deleteInchargeMessage('${msg._id}', 'sent')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
            });
        } catch (error) {
            console.error('Error:', error);
            sent.innerHTML = '<p class="error">Failed to load messages</p>';
        }
    }
    
    async function markInchargeMessageRead(id) {
        try {
            const formData = new FormData();
            formData.append('message_id', id);
            
            const response = await fetch('php_api/mark_message_read.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                loadInchargeInboxMessages();
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    async function deleteInchargeMessage(id, type) {
        if (!confirm('Delete this message?')) return;
        
        try {
            const formData = new FormData();
            formData.append('id', id);
            
            const response = await fetch('php_api/delete_message.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Message deleted', 'success');
                if (type === 'inbox') {
                    loadInchargeInboxMessages();
                } else {
                    loadInchargeSentMessages();
                }
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to delete message', 'error');
        }
    }
    
    async function loadMessageRecipients() {
        const role = document.getElementById('recipient-role-incharge').value;
        const userGroup = document.getElementById('user-select-group');
        const userSelect = document.getElementById('recipient-user-incharge');
        
        if (!role) {
            userGroup.style.display = 'none';
            return;
        }
        
        userGroup.style.display = 'block';
        userSelect.innerHTML = '<option value="">Loading...</option>';
        
        try {
            const response = await fetch(`php_api/get_users_by_role.php?role=${role}`);
            const users = await response.json();
            
            userSelect.innerHTML = '<option value="">-- Select User --</option>';
            users.forEach(user => {
                userSelect.innerHTML += `<option value="${user._id}">${user.full_name} (${user.username})</option>`;
            });
        } catch (error) {
            console.error('Error:', error);
            userSelect.innerHTML = '<option value="">Error loading users</option>';
        }
    }
    
    document.getElementById('send-message-form-incharge')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const recipientId = document.getElementById('recipient-user-incharge').value;
        const subject = document.getElementById('msg-subject-incharge').value;
        const message = document.getElementById('msg-message-incharge').value;
        
        if (!recipientId) {
            showToast('Please select a recipient', 'error');
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('recipient_id', recipientId);
            formData.append('subject', subject);
            formData.append('message', message);
            
            const response = await fetch('php_api/send_message.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Message sent successfully', 'success');
                e.target.reset();
                document.getElementById('user-select-group').style.display = 'none';
            } else {
                showToast(result.message || 'Failed to send message', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error sending message', 'error');
        }
    });
    
    // Profile Management
    async function loadInchargeProfile() {
        try {
            const response = await fetch('php_api/get_profile.php');
            const result = await response.json();
            
            if (result.success && result.user) {
                const user = result.user;
                
                // Fill view
                const display = document.getElementById('profile-info-display-incharge');
                display.innerHTML = `
                    <div class="profile-grid">
                        <div class="profile-item">
                            <label>Name:</label>
                            <strong>${user.full_name}</strong>
                        </div>
                        <div class="profile-item">
                            <label>Username:</label>
                            <strong>${user.username}</strong>
                        </div>
                        <div class="profile-item">
                            <label>Email:</label>
                            <strong>${user.email}</strong>
                        </div>
                        <div class="profile-item">
                            <label>Phone:</label>
                            <strong>${user.phone_number || 'Not provided'}</strong>
                        </div>
                        <div class="profile-item">
                            <label>Role:</label>
                            <span class="role-badge">${user.user_role}</span>
                        </div>
                        <div class="profile-item">
                            <label>Assigned Bus:</label>
                            <strong>${user.busNumber || 'Not assigned'}</strong>
                        </div>
                    </div>
                `;
                
                // Fill form
                document.getElementById('profile-username-incharge').value = user.full_name;
                document.getElementById('profile-phone-incharge').value = user.phone_number ? user.phone_number.replace(/^\+91/, '') : '';
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    function toggleInchargeProfileEdit() {
        const viewCard = document.getElementById('profile-view-card-incharge');
        const editCard = document.getElementById('profile-edit-card-incharge');
        
        if (editCard.style.display === 'none') {
            viewCard.style.display = 'none';
            editCard.style.display = 'block';
        } else {
            viewCard.style.display = 'block';
            editCard.style.display = 'none';
        }
    }
    
    document.getElementById('profile-form-incharge')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('username', document.getElementById('profile-username-incharge').value);
        formData.append('phone', document.getElementById('profile-phone-incharge').value);
        formData.append('current_password', document.getElementById('current-password-incharge').value);
        formData.append('new_password', document.getElementById('new-password-incharge').value);
        
        try {
            const response = await fetch('php_api/update_profile.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            if (result.success) {
                showToast('Profile updated successfully', 'success');
                document.getElementById('current-password-incharge').value = '';
                document.getElementById('new-password-incharge').value = '';
                loadInchargeProfile();
                toggleInchargeProfileEdit();
            } else {
                showToast(result.message || 'Failed to update profile', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Error updating profile', 'error');
        }
    });
    
    // Manage Users
    async function loadInchargeUsers() {
        const tbody = document.querySelector('#users-table-incharge tbody');
        tbody.innerHTML = '<tr><td colspan="5" class="loading">Loading...</td></tr>';
        
        try {
            const response = await fetch('php_api/get_manageable_users.php');
            const users = await response.json();
            
            tbody.innerHTML = '';
            inchargeAllUsers = users;
            
            if (!users || users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No users found</td></tr>';
                return;
            }
            
            users.forEach(user => {
                tbody.innerHTML += `
                    <tr data-role="${user.user_role}">
                        <td><strong>${user.username}</strong></td>
                        <td>${user.phone_number || 'N/A'}</td>
                        <td><span class="role-badge">${user.user_role}</span></td>
                        <td><span class="status-badge status-available">Active</span></td>
                        <td>
                            <button class="btn-icon" onclick="viewInchargeUser('${user._id}')" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        } catch (error) {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="5" class="error">Failed to load users</td></tr>';
        }
    }
    
    function filterInchargeUsers() {
        const filter = document.getElementById('role-filter-incharge').value;
        const rows = document.querySelectorAll('#users-table-incharge tbody tr');
        
        rows.forEach(row => {
            if (filter === 'all') {
                row.style.display = '';
            } else {
                const role = row.getAttribute('data-role');
                row.style.display = role === filter ? '' : 'none';
            }
        });
    }
    
    function sortInchargeTable(columnIndex) {
        const table = document.getElementById('users-table-incharge');
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.classList.contains('loading'));
        
        if (!inchargeSortDirection[columnIndex]) {
            inchargeSortDirection[columnIndex] = 'asc';
        } else {
            inchargeSortDirection[columnIndex] = inchargeSortDirection[columnIndex] === 'asc' ? 'desc' : 'asc';
        }
        
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex]?.textContent.trim() || '';
            const bValue = b.cells[columnIndex]?.textContent.trim() || '';
            
            if (inchargeSortDirection[columnIndex] === 'asc') {
                return aValue.localeCompare(bValue);
            } else {
                return bValue.localeCompare(aValue);
            }
        });
        
        tbody.innerHTML = '';
        rows.forEach(row => tbody.appendChild(row));
    }
    
    function viewInchargeUser(userId) {
        const user = inchargeAllUsers.find(u => u._id === userId);
        if (user) {
            alert(`User Details:\n\nName: ${user.username}\nRole: ${user.user_role}\nEmail: ${user.email}\nPhone: ${user.phone_number || 'N/A'}`);
        }
    }
    
    function loadInchargeMessages() {
        loadInchargeInboxMessages();
    }
    
    function refreshInchargeData() {
        loadInchargeOverviewStats();
        if (document.getElementById('my-bus-section').classList.contains('active')) loadMyBusInfo();
        if (document.getElementById('driver-section').classList.contains('active')) loadDriverInfo();
        if (document.getElementById('route-section').classList.contains('active')) loadRouteDetails();
        showToast('Data refreshed', 'success');
    }
    </script>
</body>
</html>