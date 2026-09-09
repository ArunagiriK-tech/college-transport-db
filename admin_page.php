<?php
// admin_page.php - FULLY CORRECTED Admin Dashboard
require_once 'config.php';

// Check if user is logged in and is Admin
if (!isLoggedIn() || !hasRole('Admin')) {
    header("Location: index.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);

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
    <title>Admin Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
</head>
<body class="dashboard-body">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1><i class="fas fa-bus"></i> CTMS</h1>
            <p class="sidebar-subtitle">Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <button class="nav-btn active" data-target="dashboard-section">
                <i class="fas fa-tachometer-alt"></i> 
                <span>Overview</span>
            </button>
            <button class="nav-btn" data-target="bus-section">
                <i class="fas fa-bus"></i> 
                <span>Buses</span>
            </button>
            <button class="nav-btn" data-target="driver-section">
                <i class="fas fa-id-card"></i> 
                <span>Drivers</span>
            </button>
            <button class="nav-btn" data-target="route-section">
                <i class="fas fa-route"></i> 
                <span>Routes</span>
            </button>
            <button class="nav-btn" data-target="allocation-section">
                <i class="fas fa-sitemap"></i> 
                <span>Allocations</span>
            </button>
            <button class="nav-btn" data-target="incharge-section">
                <i class="fas fa-user-shield"></i> 
                <span>In-charges</span>
            </button>
            <button class="nav-btn" data-target="gps-section">
                <i class="fas fa-map-marker-alt"></i> 
                <span>GPS Tracking</span>
            </button>
            <button class="nav-btn" data-target="notification-section" id="notification-btn">
                <i class="fas fa-bell"></i> 
                <span>Notifications</span>
                <span class="notification-badge" id="notification-badge" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="messages-section">
                <i class="fas fa-envelope"></i> 
                <span>Messages</span>
                <span class="notification-badge" id="messages-badge" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="user-management-section">
                <i class="fas fa-users-cog"></i> 
                <span>User Management</span>
            </button>
            <button class="nav-btn" data-target="alerts-section">
                <i class="fas fa-exclamation-triangle"></i> 
                <span>Alerts</span>
                <span class="notification-badge" id="alerts-badge" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="suggestions-section">
                <i class="fas fa-lightbulb"></i> 
                <span>Suggestions</span>
                <span class="notification-badge" id="suggestions-badge" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="profile-section">
                <i class="fas fa-user-circle"></i> 
                <span>Profile</span>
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
                    <button class="btn-icon" onclick="runCapacityCheck()" title="Check Capacity">
                        <i class="fas fa-users"></i>
                    </button>
                    <button class="btn-icon" onclick="runMaintenanceCheck()" title="Check Maintenance">
                        <i class="fas fa-wrench"></i>
                    </button>
                    <button class="btn-icon" onclick="refreshData()" title="Refresh Data">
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
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon bus-icon">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="total-buses">0</h3>
                            <p>Total Buses</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon driver-icon">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="total-drivers">0</h3>
                            <p>Total Drivers</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon route-icon">
                            <i class="fas fa-route"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="total-routes">0</h3>
                            <p>Total Routes</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon allocation-icon">
                            <i class="fas fa-sitemap"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="total-allocations">0</h3>
                            <p>Active Allocations</p>
                        </div>
                    </div>
                </div>
                <div class="dashboard-info">
                    <div class="info-card">
                        <h3><i class="fas fa-info-circle"></i> Quick Guide</h3>
                        <ul>
                            <li>Use the sidebar to navigate between different modules</li>
                            <li>Add buses, drivers, and routes before creating allocations</li>
                            <li>Monitor GPS tracking in real-time</li>
                            <li>Check notifications for alerts and system updates</li>
                        </ul>
                    </div>
                </div>
            </section>
            
            <!-- Bus Management Section -->
            <section id="bus-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-bus"></i> Bus Management</h2>
                    <button class="btn-secondary" onclick="loadBuses()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card">
                    <form id="add-bus-form" class="form-horizontal">
                        <h3>Add New Bus</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bus_number">Bus Number *</label>
                                <input type="text" id="bus_number" name="bus_number" placeholder="e.g., TN45AB1234" required>
                            </div>
                            <div class="form-group">
                                <label for="capacity">Seating Capacity *</label>
                                <input type="number" id="capacity" name="capacity" placeholder="e.g., 50" min="1" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="last_service_date">Last Service Date *</label>
                                <input type="date" id="last_service_date" name="last_service_date" required>
                            </div>
                            <div class="form-group">
                                <label for="bus_status">Status</label>
                                <select id="bus_status" name="status">
                                    <option value="Available">Available</option>
                                    <option value="On Duty">On Duty</option>
                                    <option value="Under Maintenance">Under Maintenance</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-plus"></i> Add Bus
                        </button>
                    </form>
                </div>
                <div class="table-container">
                    <table id="bus-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Bus Number</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Last Service</th>
                                <th>Days Since Service</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" class="loading">Loading buses...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Driver Management Section -->
            <section id="driver-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-id-card"></i> Driver Management</h2>
                    <button class="btn-secondary" onclick="loadDrivers()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card">
                    <form id="add-driver-form" class="form-horizontal">
                        <h3>Add New Driver</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="driver_name">Driver's Full Name *</label>
                                <input type="text" id="driver_name" name="name" placeholder="e.g., John Doe" required>
                            </div>
                            <div class="form-group">
                                <label for="license_details">License Number *</label>
                                <input type="text" id="license_details" name="license_details" placeholder="e.g., TN01 20230045678" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="driver_status">Status</label>
                                <select id="driver_status" name="status">
                                    <option value="Available">Available</option>
                                    <option value="On Duty">On Duty</option>
                                    <option value="On Leave">On Leave</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-plus"></i> Add Driver
                        </button>
                    </form>
                </div>
                <div class="table-container">
                    <table id="driver-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>License Number</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4" class="loading">Loading drivers...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Route Management Section -->
            <section id="route-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-route"></i> Route Management</h2>
                    <button class="btn-secondary" onclick="loadRoutes()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card">
                    <form id="add-route-form" class="form-horizontal">
                        <h3>Add New Route</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="route_name">Route Name *</label>
                                <input type="text" id="route_name" name="route_name" placeholder="e.g., North Campus Route" required>
                            </div>
                            <div class="form-group">
                                <label for="student_count">Number of Students *</label>
                                <input type="number" id="student_count" name="student_count" placeholder="e.g., 45" min="0" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="area_coverage">Area Coverage / Stops *</label>
                                <textarea id="area_coverage" name="area_coverage" placeholder="e.g., Main Gate → Stop 1 → Stop 2 → College" rows="3" required></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-plus"></i> Add Route
                        </button>
                    </form>
                </div>
                <div class="table-container">
                    <table id="route-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Route Name</th>
                                <th>Area Coverage</th>
                                <th>Students</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4" class="loading">Loading routes...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- Allocation Management Section -->
            <section id="allocation-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-sitemap"></i> Allocation Management</h2>
                    <button class="btn-secondary" onclick="loadAllocations()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card">
                    <form id="add-allocation-form" class="form-horizontal">
                        <h3>Create New Allocation</h3>
                        <p class="form-hint">Link a bus with driver, route, and in-charge</p>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="bus-select">Select Bus *</label>
                                <select name="bus_id" id="bus-select" required>
                                    <option value="">-- Select Bus --</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="driver-select">Select Driver *</label>
                                <select name="driver_id" id="driver-select" required>
                                    <option value="">-- Select Driver --</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="route-select">Select Route *</label>
                                <select name="route_id" id="route-select" required>
                                    <option value="">-- Select Route --</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="incharge-select-alloc">Assign In-charge *</label>
                                <select name="incharge_id" id="incharge-select-alloc" required>
                                    <option value="">-- Select In-charge --</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-plus"></i> Create Allocation
                        </button>
                    </form>
                </div>
                <div class="table-container">
                    <table id="allocation-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Bus Number</th>
                                <th>Driver Name</th>
                                <th>Route Name</th>
                                <th>In-Charge</th>
                                <th>Students</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" class="loading">Loading allocations...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- In-charge Management Section - FIXED -->
            <section id="incharge-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-user-shield"></i> In-charge Management</h2>
                    <button class="btn-secondary" onclick="loadIncharges()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card">
                    <form id="add-incharge-form" class="form-horizontal">
                        <h3>Assign Bus to In-charge</h3>
                        <p class="form-hint">Select a registered Transport In-charge to assign a bus</p>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="incharge-user-select">Select In-charge *</label>
                                <select name="user_id" id="incharge-user-select" required>
                                    <option value="">-- Select In-charge --</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="assign-bus-select">Assign Bus *</label>
                                <select name="bus_number" id="assign-bus-select" required>
                                    <option value="">-- Select Bus --</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-link"></i> Assign Bus to In-charge
                        </button>
                    </form>
                </div>
                <div class="table-container">
                    <table id="incharge-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Assigned Bus</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4" class="loading">Loading in-charges...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- GPS Tracking Section - FIXED -->
            <section id="gps-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-map-marker-alt"></i> Live GPS Tracking</h2>
                    <div class="header-actions">
                        <button class="btn-secondary" onclick="refreshGPS()">
                            <i class="fas fa-sync-alt"></i> Refresh Map
                        </button>
                        <button class="btn-secondary" onclick="showAllBusesOnMap()">
                            <i class="fas fa-map"></i> Show All Buses
                        </button>
                    </div>
                </div>
                <div class="card">
                    <div class="map-status" id="map-status">
                        <p><i class="fas fa-info-circle"></i> Initializing map...</p>
                    </div>
                    <div id="map" style="height: 500px; border-radius: 8px; border: 1px solid #e5e7eb;"></div>
                    <p class="map-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Blue markers:</strong> Buses with active GPS | <strong>Gray markers:</strong> Last known location
                    </p>
                </div>
            </section>

            <!-- Messages Section - FIXED with Inbox/Sent tabs -->
            <section id="messages-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-envelope"></i> Messages</h2>
                    <button class="btn-secondary" onclick="loadMessages()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <!-- Message Tabs -->
                <div class="tabs-container">
                    <button class="tab-btn active" data-tab="compose-tab">
                        <i class="fas fa-pen"></i> Compose
                    </button>
                    <button class="tab-btn" data-tab="inbox-tab">
                        <i class="fas fa-inbox"></i> Inbox
                        <span class="notification-badge" id="inbox-count-badge" style="display: none;">0</span>
                    </button>
                    <button class="tab-btn" data-tab="sent-tab">
                        <i class="fas fa-paper-plane"></i> Sent
                    </button>
                </div>
                
                <!-- Compose Tab -->
                <div id="compose-tab" class="tab-content active">
                    <div class="card">
                        <h3>Send Message</h3>
                        <form id="send-message-form" class="form-horizontal">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="recipient-type">Send To *</label>
                                    <select id="recipient-type" name="recipient_type" required onchange="updateRecipientOptions()">
                                        <option value="">-- Select --</option>
                                        <option value="all">All Users</option>
                                        <option value="role">Specific Role</option>
                                        <option value="specific">Specific User</option>
                                    </select>
                                </div>
                                <div class="form-group" id="role-group" style="display:none;">
                                    <label for="recipient-role">Select Role *</label>
                                    <select id="recipient-role" name="recipient_role">
                                        <option value="">-- Select Role --</option>
                                        <option value="Transport In-charge">Transport In-charge</option>
                                        <option value="Driver">Driver</option>
                                        <option value="Security">Security</option>
                                        <option value="Student">Student</option>
                                    </select>
                                </div>
                                <div class="form-group" id="user-group" style="display:none;">
                                    <label for="recipient-user">Select User *</label>
                                    <select id="recipient-user" name="recipient_id">
                                        <option value="">-- Select User --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="msg-subject">Subject *</label>
                                <input type="text" id="msg-subject" name="subject" required>
                            </div>
                            <div class="form-group">
                                <label for="msg-message">Message *</label>
                                <textarea id="msg-message" name="message" rows="4" required></textarea>
                            </div>
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="send_sms" value="1">
                                    Also send SMS (if phone available)
                                </label>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Inbox Tab -->
                <div id="inbox-tab" class="tab-content">
                    <div class="card">
                        <h3>Inbox Messages</h3>
                        <div id="messages-inbox" class="messages-list">
                            <p class="loading">Loading messages...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Sent Tab -->
                <div id="sent-tab" class="tab-content">
                    <div class="card">
                        <h3>Sent Messages</h3>
                        <div id="messages-sent" class="messages-list">
                            <p class="loading">Loading sent messages...</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- User Management Section - FIXED with Role Sorting -->
            <section id="user-management-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-users-cog"></i> User Management</h2>
                    <button class="btn-secondary" onclick="loadManageableUsers()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div class="card">
                    <h3>Add New User</h3>
                    <form id="add-user-form" class="form-horizontal">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new-username">Full Name *</label>
                                <input type="text" id="new-username" name="username" required>
                            </div>
                            <div class="form-group">
                                <label for="new-phone">Phone Number (Optional)</label>
                                <input type="tel" id="new-phone" name="phone" pattern="[0-9]{10}" placeholder="9876543210">
                                <small>Optional: For SMS alerts</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new-password">Password *</label>
                                <input type="password" id="new-password" name="password" minlength="6" required>
                            </div>
                            <div class="form-group">
                                <label for="new-role">Role *</label>
                                <select id="new-role" name="user_role" required>
                                    <option value="">-- Select Role --</option>
                                    <option value="Transport In-charge">Transport In-charge</option>
                                    <option value="Driver">Driver</option>
                                    <option value="Security">Security</option>
                                    <option value="Student">Student</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-user-plus"></i> Add User
                        </button>
                    </form>
                </div>
                
                <!-- Role Filter -->
                <div class="card">
                    <div class="form-group">
                        <label for="role-filter">Filter by Role:</label>
                        <select id="role-filter" onchange="filterUsersByRole()">
                            <option value="all">All Users</option>
                            <option value="Transport In-charge">Transport In-charge</option>
                            <option value="Driver">Driver</option>
                            <option value="Security">Security</option>
                            <option value="Student">Student</option>
                        </select>
                    </div>
                </div>
                
                <!-- Users Table with Sorting -->
                <div class="table-container">
                    <table id="users-table" class="data-table sortable">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0)">Name <i class="fas fa-sort"></i></th>
                                <th onclick="sortTable(1)">Phone <i class="fas fa-sort"></i></th>
                                <th onclick="sortTable(2)">Role <i class="fas fa-sort"></i></th>
                                <th onclick="sortTable(3)">Status <i class="fas fa-sort"></i></th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5" class="loading">Loading users...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Alerts Section - FIXED with Mark as Seen -->
            <section id="alerts-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-exclamation-triangle"></i> Alerts</h2>
                    <button class="btn-secondary" onclick="loadAlerts()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div id="alerts-list" class="alerts-container">
                    <p class="loading">Loading alerts...</p>
                </div>
            </section>

            <!-- Suggestions Section - FIXED with Mark as Read -->
            <section id="suggestions-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-lightbulb"></i> Student Suggestions</h2>
                    <button class="btn-secondary" onclick="loadSuggestions()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div class="table-container">
                    <table id="suggestions-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Category</th>
                                <th>Subject</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="7" class="loading">Loading suggestions...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Profile Section - FIXED with View/Edit Mode -->
            <section id="profile-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-user-circle"></i> My Profile</h2>
                </div>
                
                <!-- Profile View Card -->
                <div class="card" id="profile-view-card">
                    <div class="profile-header">
                        <h3>Profile Information</h3>
                        <button class="btn-secondary" onclick="toggleProfileEdit()">
                            <i class="fas fa-edit"></i> Edit Profile
                        </button>
                    </div>
                    <div id="profile-info-display" class="profile-details">
                        <p class="loading">Loading profile...</p>
                    </div>
                </div>
                
                <!-- Profile Edit Card (Hidden by default) -->
                <div class="card" id="profile-edit-card" style="display: none;">
                    <div class="profile-header">
                        <h3>Edit Profile</h3>
                        <button class="btn-secondary" onclick="toggleProfileEdit()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                    <form id="profile-form" class="form-horizontal">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="profile-username">Full Name *</label>
                                <input type="text" id="profile-username" name="username" required>
                            </div>
                            <div class="form-group">
                                <label for="profile-phone">Phone Number (Optional)</label>
                                <input type="tel" id="profile-phone" name="phone" pattern="[0-9]{10}" placeholder="9876543210">
                                <small>Optional: For SMS alerts</small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current-password">Current Password (if changing)</label>
                                <input type="password" id="current-password" name="current_password" placeholder="Leave blank to keep current">
                            </div>
                            <div class="form-group">
                                <label for="new-password-profile">New Password</label>
                                <input type="password" id="new-password-profile" name="new_password" minlength="6" placeholder="Min 6 characters">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </section>

            <!-- Notifications Section -->
            <section id="notification-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-bell"></i> Notifications & Alerts</h2>
                    <button class="btn-secondary" onclick="loadNotifications()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="notification-container">
                    <ul id="notification-list" class="notification-list">
                        <li class="loading">Loading notifications...</li>
                    </ul>
                </div>
            </section>

        </div>
    </main>
                
    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="script.js"></script>
    
    <script>
    // ========== ADMIN PAGE SPECIFIC FIXES ==========
    
    // Tab Navigation for Messages
    document.addEventListener('DOMContentLoaded', () => {
        const tabButtons = document.querySelectorAll('.tab-btn');
        
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all tabs
                tabButtons.forEach(btn => btn.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                
                // Add active class to clicked tab
                button.classList.add('active');
                const tabId = button.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
                
                // Load content based on tab
                if (tabId === 'inbox-tab') {
                    loadInboxMessages();
                } else if (tabId === 'sent-tab') {
                    loadSentMessages();
                }
            });
        });
    });
    
    // Load Inbox Messages
    async function loadInboxMessages() {
        const inbox = document.getElementById('messages-inbox');
        if (!inbox) return;
        
        inbox.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_messages.php?type=inbox');
            const messages = await response.json();
            
            inbox.innerHTML = '';
            
            if (!messages || messages.length === 0) {
                inbox.innerHTML = '<p class="no-data">No messages in inbox</p>';
                return;
            }
            
            // Update badge
            const badge = document.getElementById('inbox-count-badge');
            const unreadCount = messages.filter(m => !m.read).length;
            if (badge) {
                if (unreadCount > 0) {
                    badge.textContent = unreadCount;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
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
                            ${!msg.read ? `<button onclick="markMessageRead('${msg._id}')" class="btn-sm btn-primary">Mark as Read</button>` : ''}
                            <button onclick="deleteMessage('${msg._id}')" class="btn-sm btn-danger">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
            });
        } catch (error) {
            console.error('Error loading inbox:', error);
            inbox.innerHTML = '<p class="error">Failed to load messages</p>';
        }
    }
    
    // Load Sent Messages
    async function loadSentMessages() {
        const sent = document.getElementById('messages-sent');
        if (!sent) return;
        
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
                            <button onclick="deleteMessage('${msg._id}')" class="btn-sm btn-danger">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
            });
        } catch (error) {
            console.error('Error loading sent messages:', error);
            sent.innerHTML = '<p class="error">Failed to load messages</p>';
        }
    }
    
    // Delete Message Function
    async function deleteMessage(id) {
        if (!confirm('Delete this message?')) return;
        
        try {
            const formData = new FormData();
            formData.append('id', id);
            
            const response = await fetch('php_api/delete_message.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Message deleted', 'success');
                loadInboxMessages();
                loadSentMessages();
            } else {
                showToast(result?.message || 'Failed to delete', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to delete message', 'error');
        }
    }
    
    // Filter Users by Role
    function filterUsersByRole() {
        const filter = document.getElementById('role-filter').value;
        const rows = document.querySelectorAll('#users-table tbody tr');
        
        rows.forEach(row => {
            if (filter === 'all') {
                row.style.display = '';
            } else {
                const role = row.getAttribute('data-role');
                row.style.display = role === filter ? '' : 'none';
            }
        });
    }
    
    // Sort Table Function
    let sortDirection = {};
    function sortTable(columnIndex) {
        const table = document.getElementById('users-table');
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr')).filter(row => !row.classList.contains('loading'));
        
        // Initialize sort direction for this column
        if (!sortDirection[columnIndex]) {
            sortDirection[columnIndex] = 'asc';
        } else {
            sortDirection[columnIndex] = sortDirection[columnIndex] === 'asc' ? 'desc' : 'asc';
        }
        
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex]?.textContent.trim() || '';
            const bValue = b.cells[columnIndex]?.textContent.trim() || '';
            
            if (sortDirection[columnIndex] === 'asc') {
                return aValue.localeCompare(bValue);
            } else {
                return bValue.localeCompare(aValue);
            }
        });
        
        // Clear tbody and append sorted rows
        tbody.innerHTML = '';
        rows.forEach(row => tbody.appendChild(row));
    }
    
    // Toggle Profile Edit Mode
    function toggleProfileEdit() {
        const viewCard = document.getElementById('profile-view-card');
        const editCard = document.getElementById('profile-edit-card');
        
        if (editCard.style.display === 'none') {
            viewCard.style.display = 'none';
            editCard.style.display = 'block';
        } else {
            viewCard.style.display = 'block';
            editCard.style.display = 'none';
        }
    }
    
    // Enhanced Load Profile with Display
    async function loadProfileWithDisplay() {
        try {
            const response = await fetch('php_api/get_profile.php');
            const result = await response.json();
            
            if (result?.success && result.profile) {
                const profile = result.profile;
                
                // Fill form fields
                document.getElementById('profile-username').value = profile.username || '';
                const phoneInput = document.getElementById('profile-phone');
                if (phoneInput && profile.phone) {
                    phoneInput.value = profile.phone.replace(/^\+91/, '');
                }
                
                // Display profile info
                const display = document.getElementById('profile-info-display');
                if (display) {
                    display.innerHTML = `
                        <div class="profile-grid">
                            <div class="profile-item">
                                <label>Name:</label>
                                <strong>${profile.username}</strong>
                            </div>
                            <div class="profile-item">
                                <label>Phone:</label>
                                <strong>${profile.phone || 'Not provided'}</strong>
                            </div>
                            <div class="profile-item">
                                <label>Role:</label>
                                <strong>${profile.user_role}</strong>
                            </div>
                            <div class="profile-item">
                                <label>Status:</label>
                                <span class="status-badge">${profile.status}</span>
                            </div>
                            <div class="profile-item">
                                <label>Account Created:</label>
                                <strong>${profile.created_at}</strong>
                            </div>
                        </div>
                    `;
                }
            }
        } catch (error) {
            console.error('Error loading profile:', error);
        }
    }
    
    // Profile Form Submit with Toggle Back
    document.getElementById('profile-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch('php_api/update_profile.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Profile updated successfully', 'success');
                document.getElementById('current-password').value = '';
                document.getElementById('new-password-profile').value = '';
                
                // Reload profile and switch back to view mode
                await loadProfileWithDisplay();
                toggleProfileEdit();
            } else {
                showToast(result?.message || 'Failed to update profile', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to update profile', 'error');
        }
    });
    
    // Enhanced Load Manageable Users with Role Attribute
    async function loadManageableUsersEnhanced() {
        const tbody = document.querySelector('#users-table tbody');
        if (!tbody) return;
        
        tbody.innerHTML = '<tr><td colspan="5" class="loading">Loading...</td></tr>';
        
        try {
            const response = await fetch('php_api/get_manageable_users.php');
            const users = await response.json();
            
            tbody.innerHTML = '';
            
            if (!users || users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No users found</td></tr>';
                return;
            }
            
            // Sort by role first
            users.sort((a, b) => a.user_role.localeCompare(b.user_role));
            
            users.forEach(user => {
                tbody.innerHTML += `
                    <tr data-role="${user.user_role}">
                        <td><strong>${user.username}</strong></td>
                        <td>${user.phone}</td>
                        <td><span class="role-badge">${user.user_role}</span></td>
                        <td><span class="status-badge">${user.status}</span></td>
                        <td>
                            <button class="btn-icon" onclick="changeUserPassword('${user._id}', '${user.username}')" title="Change Password">
                                <i class="fas fa-key"></i>
                            </button>
                            <button class="btn-icon btn-delete" onclick="deleteUser('${user._id}', '${user.username}')" title="Delete">
                                <i class="fas fa-trash"></i>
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
    
    // Override default loadManageableUsers
    window.loadManageableUsers = loadManageableUsersEnhanced;
    
    // Enhanced Load Alerts with Mark as Seen
    async function loadAlertsEnhanced() {
        const container = document.getElementById('alerts-list');
        if (!container) return;
        
        container.innerHTML = '<p class="loading">Loading...</p>';
        
        try {
            const response = await fetch('php_api/get_alerts.php');
            const alerts = await response.json();
            
            container.innerHTML = '';
            
            if (!alerts || alerts.length === 0) {
                container.innerHTML = '<p class="no-data">No alerts</p>';
                // Update badge
                const badge = document.getElementById('alerts-badge');
                if (badge) badge.style.display = 'none';
                return;
            }
            
            // Update badge
            const badge = document.getElementById('alerts-badge');
            if (badge) {
                badge.textContent = alerts.length;
                badge.style.display = 'inline-block';
            }
            
            alerts.forEach(alert => {
                container.innerHTML += `
                    <div class="alert-item alert-${alert.alert_type.toLowerCase()}">
                        <div class="alert-header">
                            <strong>${alert.alert_type}</strong>
                            <span>${alert.sent_at}</span>
                        </div>
                        <div class="alert-subject">${alert.subject}</div>
                        <div class="alert-details">
                            <p>${alert.message}</p>
                            ${alert.bus_number !== 'N/A' ? `<p><strong>Bus:</strong> ${alert.bus_number}</p>` : ''}
                            ${alert.location !== 'N/A' ? `<p><strong>Location:</strong> ${alert.location}</p>` : ''}
                            <p><strong>From:</strong> ${alert.sender_name} (${alert.sender_role})</p>
                        </div>
                        <div class="alert-actions">
                            <button onclick="markAlertAsSeen('${alert._id}')" class="btn-sm btn-primary">
                                <i class="fas fa-check"></i> Mark as Seen & Move to Inbox
                            </button>
                        </div>
                    </div>
                `;
            });
        } catch (error) {
            console.error('Error:', error);
            container.innerHTML = '<p class="error">Failed to load alerts</p>';
        }
    }
    
    // Mark Alert as Seen
    async function markAlertAsSeen(alertId) {
        try {
            const formData = new FormData();
            formData.append('alert_id', alertId);
            
            const response = await fetch('php_api/mark_alert_seen.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Alert moved to inbox', 'success');
                loadAlertsEnhanced();
                loadInboxMessages();
            } else {
                showToast(result?.message || 'Failed to mark alert', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to mark alert', 'error');
        }
    }
    
    // Override default loadAlerts
    window.loadAlerts = loadAlertsEnhanced;
    
    // Enhanced Load Suggestions with Mark as Read
    async function loadSuggestionsEnhanced() {
        const tbody = document.querySelector('#suggestions-table tbody');
        if (!tbody) return;
        
        tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading...</td></tr>';
        
        try {
            const response = await fetch('php_api/get_suggestions.php');
            const suggestions = await response.json();
            
            tbody.innerHTML = '';
            
            if (!suggestions || suggestions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="no-data">No suggestions</td></tr>';
                // Update badge
                const badge = document.getElementById('suggestions-badge');
                if (badge) badge.style.display = 'none';
                return;
            }
            
            // Update badge (count unread)
            const unreadCount = suggestions.filter(s => s.status === 'Pending').length;
            const badge = document.getElementById('suggestions-badge');
            if (badge) {
                if (unreadCount > 0) {
                    badge.textContent = unreadCount;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
            
            suggestions.forEach(sug => {
                tbody.innerHTML += `
                    <tr>
                        <td>${sug.student_name}</td>
                        <td>${sug.category}</td>
                        <td>${sug.subject}</td>
                        <td><span class="priority-${sug.priority.toLowerCase()}">${sug.priority}</span></td>
                        <td><span class="status-badge">${sug.status}</span></td>
                        <td>${sug.submitted_at}</td>
                        <td>
                            <button class="btn-icon" onclick="viewSuggestion('${sug._id}')" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn-icon btn-primary" onclick="markSuggestionRead('${sug._id}')" title="Mark as Read & Move to Inbox">
                                <i class="fas fa-check"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        } catch (error) {
            console.error('Error:', error);
            tbody.innerHTML = '<tr><td colspan="7" class="error">Failed to load suggestions</td></tr>';
        }
    }
    
    // Mark Suggestion as Read
    async function markSuggestionRead(suggestionId) {
        try {
            const formData = new FormData();
            formData.append('suggestion_id', suggestionId);
            
            const response = await fetch('php_api/mark_suggestion_read.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Suggestion moved to inbox', 'success');
                loadSuggestionsEnhanced();
                loadInboxMessages();
            } else {
                showToast(result?.message || 'Failed to mark suggestion', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to mark suggestion', 'error');
        }
    }
    
    // Override default loadSuggestions
    window.loadSuggestions = loadSuggestionsEnhanced;
    
    // Enhanced GPS with Last Known Location
    let mapInitialized = false;
    
    async function showAllBusesOnMap() {
        if (!map) {
            showToast('Please wait for map to initialize', 'info');
            return;
        }
        
        const statusDiv = document.getElementById('map-status');
        if (statusDiv) {
            statusDiv.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Loading all buses...</p>';
        }
        
        try {
            // Get all buses
            const busesResponse = await fetch('php_api/get_buses.php');
            const buses = await busesResponse.json();
            
            // Get GPS data
            const gpsResponse = await fetch('php_api/get_gps.php');
            const gpsData = await gpsResponse.json();
            
            // Clear existing markers
            Object.values(markers).forEach(marker => map.removeLayer(marker));
            markers = {};
            
            let busesWithGPS = 0;
            let busesWithoutGPS = 0;
            
            buses.forEach(bus => {
                const gpsRecord = gpsData.find(g => g.bus_number === bus.bus_number);
                
                if (gpsRecord) {
                    const lat = parseFloat(gpsRecord.lat);
                    const lng = parseFloat(gpsRecord.lng);
                    
                    if (!isNaN(lat) && !isNaN(lng)) {
                        const isRecent = gpsRecord.isRecent !== false;
                        const iconColor = isRecent ? '#3b82f6' : '#9ca3af';
                        const statusText = isRecent ? 'Active GPS' : 'Last Known Location';
                        
                        const busIcon = L.divIcon({
                            html: `<i class="fas fa-bus" style="color: ${iconColor}; font-size: 24px;"></i>`,
                            className: 'bus-marker',
                            iconSize: [30, 30]
                        });
                        
                        const popup = `
                            <div style="text-align: center;">
                                <h4 style="margin: 0 0 8px 0;"><i class="fas fa-bus"></i> ${bus.bus_number}</h4>
                                <p style="margin: 4px 0;"><strong>Status:</strong> ${bus.status}</p>
                                <p style="margin: 4px 0;"><strong>GPS:</strong> ${statusText}</p>
                                <p style="margin: 4px 0;"><strong>Last Update:</strong><br>${gpsRecord.timestamp}</p>
                            </div>
                        `;
                        
                        markers[bus.bus_number] = L.marker([lat, lng], { icon: busIcon })
                            .addTo(map)
                            .bindPopup(popup);
                        
                        if (isRecent) busesWithGPS++;
                        else busesWithoutGPS++;
                    }
                }
            });
            
            if (statusDiv) {
                statusDiv.innerHTML = `
                    <p><i class="fas fa-check-circle"></i> 
                    Showing ${busesWithGPS} buses with active GPS, ${busesWithoutGPS} at last known location</p>
                `;
            }
            
            showToast(`Loaded ${busesWithGPS + busesWithoutGPS} buses on map`, 'success');
        } catch (error) {
            console.error('Error:', error);
            if (statusDiv) {
                statusDiv.innerHTML = '<p class="error"><i class="fas fa-exclamation-circle"></i> Failed to load buses</p>';
            }
        }
    }
    
    // Initialize everything on page load
    document.addEventListener('DOMContentLoaded', () => {
        loadProfileWithDisplay();
        loadInboxMessages();
        
        // Initialize map when GPS section is opened
        const gpsBtn = document.querySelector('[data-target="gps-section"]');
        if (gpsBtn) {
            gpsBtn.addEventListener('click', () => {
                if (!mapInitialized) {
                    setTimeout(() => {
                        if (typeof initMap === 'function') {
                            initMap();
                            setTimeout(showAllBusesOnMap, 1000);
                        }
                        mapInitialized = true;
                    }, 500);
                }
            });
        }
    });
    </script>
</body>
</html>