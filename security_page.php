<?php
// security_page.php - Security Dashboard
require_once 'config.php';

// Check if user is logged in and is Security
if (!isLoggedIn() || !hasRole('Security')) {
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

// Get today's date
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="dashboard-body">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1><i class="fas fa-shield-alt"></i> CTMS</h1>
            <p class="sidebar-subtitle">Security Panel</p>
        </div>
        <nav class="sidebar-nav">
            <button class="nav-btn active" data-target="overview-section">
                <i class="fas fa-tachometer-alt"></i> 
                <span>Overview</span>
            </button>
            <button class="nav-btn" data-target="bus-list-section">
                <i class="fas fa-list"></i> 
                <span>All Buses</span>
            </button>
            <button class="nav-btn" data-target="attendance-section">
                <i class="fas fa-clipboard-check"></i> 
                <span>Mark Attendance</span>
            </button>
            <button class="nav-btn" data-target="movement-log-section">
                <i class="fas fa-history"></i> 
                <span>Movement Log</span>
            </button>
            <button class="nav-btn" data-target="notifications-section" id="notification-btn-security">
                <i class="fas fa-bell"></i> 
                <span>Notifications</span>
                <span class="notification-badge" id="notification-badge-security" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="log-movement-section">
                <i class="fas fa-clipboard-check"></i> 
                <span>Log Movement</span>
            </button>
            <button class="nav-btn" data-target="generate-report-section">
                <i class="fas fa-file-alt"></i> 
                <span>Generate Report</span>
            </button>
            <button class="nav-btn" data-target="security-alert-section">
                <i class="fas fa-exclamation-triangle"></i> 
                <span>Send Alert</span>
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
                    <span class="badge-info"><i class="fas fa-shield-alt"></i> Security Personnel</span>
                    <span class="badge-info"><i class="fas fa-calendar"></i> <?= date('l, F d, Y') ?></span>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            
            <!-- Overview Section -->
            <section id="overview-section" class="section active">
                <h2>Dashboard Overview</h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon bus-icon">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="total-buses-security">0</h3>
                            <p>Total Buses</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="buses-on-duty">0</h3>
                            <p>Buses On Duty</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info-icon">
                            <i class="fas fa-parking"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="buses-on-campus">0</h3>
                            <p>Buses On Campus</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning-icon">
                            <i class="fas fa-wrench"></i>
                        </div>
                        <div class="stat-content">
                            <h3 id="buses-maintenance">0</h3>
                            <p>Under Maintenance</p>
                        </div>
                    </div>
                </div>
                
                <div class="info-cards-grid">
                    <div class="info-card">
                        <h3><i class="fas fa-clipboard-list"></i> Your Responsibilities</h3>
                        <ul>
                            <li>Monitor all incoming and outgoing buses at the gate</li>
                            <li>Mark attendance of buses entering/exiting campus</li>
                            <li>Verify driver identity and authorization</li>
                            <li>Log movement times accurately</li>
                            <li>Report any suspicious activity immediately</li>
                            <li>Ensure proper vehicle documentation</li>
                            <li>Coordinate with transport office for verification</li>
                        </ul>
                    </div>
                    
                    <div class="info-card">
                        <h3><i class="fas fa-phone-alt"></i> Emergency Contacts</h3>
                        <ul>
                            <li><strong>Transport Office:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Security Control Room:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Admin Office:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Police:</strong> 100</li>
                            <li><strong>Ambulance:</strong> 108</li>
                        </ul>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> All bus movements should be logged. If you notice any unauthorized vehicle or suspicious activity, immediately report to the control room.
                </div>
            </section>
            
            <!-- Bus List Section -->
            <section id="bus-list-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-list"></i> All Buses</h2>
                    <button class="btn-secondary" onclick="loadAllBusesSecurity()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div class="card">
                    <div class="filter-group">
                        <label for="status-filter">Filter by Status:</label>
                        <select id="status-filter" onchange="filterBusesByStatus()">
                            <option value="all">All Buses</option>
                            <option value="Available">Available</option>
                            <option value="On Duty">On Duty</option>
                            <option value="Under Maintenance">Under Maintenance</option>
                            <option value="Breakdown">Breakdown</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-container">
                    <table id="buses-security-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Bus Number</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Driver</th>
                                <th>Route</th>
                                <th>Last Service</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" class="loading">Loading buses...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            
            <!-- Attendance Section -->
            <section id="attendance-section" class="section">
                <h2><i class="fas fa-clipboard-check"></i> Mark Bus Attendance</h2>
                
                <div class="card">
                    <h3>Log Bus Movement</h3>
                    <form id="attendance-form" class="form-horizontal">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="attendance-bus">Select Bus *</label>
                                <select id="attendance-bus" name="bus_id" required>
                                    <option value="">-- Select Bus --</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="movement-type">Movement Type *</label>
                                <select id="movement-type" name="movement_type" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="Entry">Entry (Arriving)</option>
                                    <option value="Exit">Exit (Departing)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="movement-time">Time *</label>
                                <input type="time" id="movement-time" name="movement_time" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="driver-verified">Driver Verified</label>
                                <select id="driver-verified" name="driver_verified">
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="remarks">Remarks (Optional)</label>
                                <textarea id="remarks" name="remarks" rows="3" placeholder="Any observations or notes..."></textarea>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Log Movement
                        </button>
                    </form>
                </div>
                
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Important:</strong> Always verify driver identity before allowing entry/exit. If driver is not verified or documents are missing, report to transport office immediately.
                </div>
            </section>
            
            <!-- Movement Log Section -->
            <section id="movement-log-section" class="section">
                <div class="section-header">
                    <h2><i class="fas fa-history"></i> Today's Movement Log</h2>
                    <button class="btn-secondary" onclick="loadMovementLog()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                
                <div class="card">
                    <div class="filter-group">
                        <label for="movement-filter">Filter:</label>
                        <select id="movement-filter" onchange="filterMovementLog()">
                            <option value="all">All Movements</option>
                            <option value="Entry">Entry Only</option>
                            <option value="Exit">Exit Only</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-container">
                    <table id="movement-log-table" class="data-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Bus Number</th>
                                <th>Movement</th>
                                <th>Driver Verified</th>
                                <th>Logged By</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" class="loading">Loading movement log...</td></tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="export-section mt-3">
                    <button class="btn-secondary" onclick="exportMovementLog()">
                        <i class="fas fa-download"></i> Export Today's Log
                    </button>
                </div>
            </section>
            
            <!-- Notifications Section -->
            <section id="notifications-section" class="section">
                <h2><i class="fas fa-bell"></i> Notifications & Alerts</h2>
                <div class="notification-container">
                    <ul id="notification-list-security" class="notification-list">
                        <li class="loading">Loading notifications...</li>
                    </ul>
                </div>
            </section>

        </div>
    </main>
    
    <!-- Scripts -->
    <script>
        // Security specific JavaScript
        let allBuses = [];
        let allMovements = [];
        
        // Navigation
        function setupSecurityNavigation() {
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
        
        // Load all buses with allocations
        async function loadAllBusesSecurity() {
            const tbody = document.querySelector('#buses-security-table tbody');
            const select = document.getElementById('attendance-bus');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="6" class="loading">Loading buses...</td></tr>';
            
            try {
                const [buses, allocations] = await Promise.all([
                    fetch('php_api/get_buses.php').then(r => r.json()),
                    fetch('php_api/get_allocations.php').then(r => r.json())
                ]);
                
                allBuses = buses || [];
                
                tbody.innerHTML = '';
                if (select) select.innerHTML = '<option value="">-- Select Bus --</option>';
                
                if (allBuses.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="no-data">No buses found</td></tr>';
                    return;
                }
                
                // Create allocation lookup
                const allocationMap = {};
                if (allocations) {
                    allocations.forEach(alloc => {
                        allocationMap[alloc.bus_number] = alloc;
                    });
                }
                
                // Update stats
                let onDuty = 0, onCampus = 0, maintenance = 0;
                
                allBuses.forEach(bus => {
                    const allocation = allocationMap[bus.bus_number];
                    const driver = allocation ? allocation.driver_name : 'Not Assigned';
                    const route = allocation ? allocation.route_name : 'Not Assigned';
                    
                    // Count status
                    if (bus.status === 'On Duty') onDuty++;
                    else if (bus.status === 'Available') onCampus++;
                    else if (bus.status === 'Under Maintenance') maintenance++;
                    
                    tbody.innerHTML += `
                        <tr data-status="${bus.status}">
                            <td><strong>${bus.bus_number}</strong></td>
                            <td>${bus.capacity}</td>
                            <td><span class="status-badge status-${bus.status.toLowerCase().replace(' ', '-')}">${bus.status}</span></td>
                            <td>${driver}</td>
                            <td>${route}</td>
                            <td>${bus.last_service_date}</td>
                        </tr>
                    `;
                    
                    if (select) {
                        select.innerHTML += `<option value="${bus._id}">${bus.bus_number} - ${bus.status}</option>`;
                    }
                });
                
                // Update stats
                document.getElementById('total-buses-security').textContent = allBuses.length;
                document.getElementById('buses-on-duty').textContent = onDuty;
                document.getElementById('buses-on-campus').textContent = onCampus;
                document.getElementById('buses-maintenance').textContent = maintenance;
                
            } catch (error) {
                console.error('Error loading buses:', error);
                tbody.innerHTML = '<tr><td colspan="6" class="error">Failed to load buses</td></tr>';
            }
        }
        
        // Filter buses by status
        function filterBusesByStatus() {
            const filter = document.getElementById('status-filter').value;
            const rows = document.querySelectorAll('#buses-security-table tbody tr');
            
            rows.forEach(row => {
                if (filter === 'all') {
                    row.style.display = '';
                } else {
                    const status = row.getAttribute('data-status');
                    row.style.display = status === filter ? '' : 'none';
                }
            });
        }
        
        // Attendance form submission
        document.getElementById('attendance-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('logged_by', '<?= $username ?>');
            formData.append('logged_date', '<?= $today ?>');
            
            try {
                const response = await fetch('php_api/log_movement.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Movement logged successfully!', 'success');
                    e.target.reset();
                    // Set current time as default
                    document.getElementById('movement-time').value = new Date().toTimeString().slice(0, 5);
                    loadMovementLog();
                } else {
                    showToast(result.message || 'Failed to log movement', 'error');
                }
            } catch (error) {
                console.error('Error logging movement:', error);
                showToast('Error logging movement', 'error');
            }
        });
        
        // Load movement log
        async function loadMovementLog() {
            const tbody = document.querySelector('#movement-log-table tbody');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="6" class="loading">Loading movement log...</td></tr>';
            
            try {
                const response = await fetch('php_api/get_movement_log.php');
                const movements = await response.json();
                
                allMovements = movements || [];
                
                tbody.innerHTML = '';
                
                if (allMovements.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="no-data">No movements logged today</td></tr>';
                    return;
                }
                
                allMovements.forEach(movement => {
                    const movementClass = movement.movement_type === 'Entry' ? 'badge-success' : 'badge-warning';
                    const verifiedClass = movement.driver_verified === 'Yes' ? 'text-success' : 'text-danger';
                    
                    tbody.innerHTML += `
                        <tr data-movement="${movement.movement_type}">
                            <td><strong>${movement.movement_time}</strong></td>
                            <td>${movement.bus_number}</td>
                            <td><span class="badge ${movementClass}">${movement.movement_type}</span></td>
                            <td class="${verifiedClass}"><strong>${movement.driver_verified}</strong></td>
                            <td>${movement.logged_by}</td>
                            <td>${movement.remarks || '-'}</td>
                        </tr>
                    `;
                });
                
            } catch (error) {
                console.error('Error loading movement log:', error);
                tbody.innerHTML = '<tr><td colspan="6" class="error">Failed to load movement log</td></tr>';
            }
        }
        
        // Filter movement log
        function filterMovementLog() {
            const filter = document.getElementById('movement-filter').value;
            const rows = document.querySelectorAll('#movement-log-table tbody tr');
            
            rows.forEach(row => {
                if (filter === 'all') {
                    row.style.display = '';
                } else {
                    const movement = row.getAttribute('data-movement');
                    row.style.display = movement === filter ? '' : 'none';
                }
            });
        }
        
        // Export movement log
        function exportMovementLog() {
            if (allMovements.length === 0) {
                showToast('No data to export', 'error');
                return;
            }
            
            // Create CSV content
            let csv = 'Time,Bus Number,Movement Type,Driver Verified,Logged By,Remarks\n';
            allMovements.forEach(movement => {
                csv += `"${movement.movement_time}","${movement.bus_number}","${movement.movement_type}","${movement.driver_verified}","${movement.logged_by}","${movement.remarks || ''}"\n`;
            });
            
            // Create download
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `movement_log_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            showToast('Movement log exported successfully!', 'success');
        }
        
        // Load notifications
        async function loadSecurityNotifications() {
            const list = document.getElementById('notification-list-security');
            const badge = document.getElementById('notification-badge-security');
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
                    const noteClass = note.message.includes('breakdown') || note.message.includes('alert') ? 'notification-warning' : '';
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
            setupSecurityNavigation();
            loadAllBusesSecurity();
            loadMovementLog();
            loadSecurityNotifications();
            
            // Set current time as default
            const timeInput = document.getElementById('movement-time');
            if (timeInput) {
                timeInput.value = new Date().toTimeString().slice(0, 5);
            }
            
            // Auto-refresh notifications every 30 seconds
            setInterval(loadSecurityNotifications, 30000);
            
            // Auto-refresh movement log every 60 seconds
            setInterval(loadMovementLog, 60000);
        });
    </script>

    <!-- Enhanced Movement Logging -->
    <section id="log-movement-section" class="section">
        <h2><i class="fas fa-clipboard-check"></i> Log Vehicle Movement</h2>
        
        <div class="card">
            <form id="vehicle-movement-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="movement-bus">Select Bus *</label>
                        <select id="movement-bus" name="bus_id" required>
                            <option value="">-- Select Bus --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="movement-type">Movement Type *</label>
                        <select id="movement-type" name="movement_type" required>
                            <option value="">-- Select Type --</option>
                            <option value="Entry">🔵 Entry (Arriving)</option>
                            <option value="Exit">🟢 Exit (Departing)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="movement-time">Time *</label>
                        <input type="time" id="movement-time" name="movement_time" required>
                    </div>
                    <div class="form-group">
                        <label for="km-reading">KM Reading *</label>
                        <input type="number" id="km-reading" name="km_reading" placeholder="Current odometer reading" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="fuel-level">Fuel Level</label>
                        <select id="fuel-level" name="fuel_level">
                            <option value="">-- Not Checked --</option>
                            <option value="Full">Full</option>
                            <option value="3/4">3/4</option>
                            <option value="1/2">Half</option>
                            <option value="1/4">1/4</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="driver-verified">Driver Verified</label>
                        <select id="driver-verified" name="driver_verified">
                            <option value="Yes">Yes</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="movement-remarks">Remarks</label>
                    <textarea id="movement-remarks" name="remarks" rows="2"></textarea>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Log Movement
                </button>
            </form>
        </div>
    </section>

    <!-- Generate Report Section -->
    <section id="generate-report-section" class="section">
        <h2><i class="fas fa-file-alt"></i> Generate Security Report</h2>
        
        <div class="card">
            <form id="security-report-form">
                <div class="form-group">
                    <label for="report-date">Report Date *</label>
                    <input type="date" id="report-date" name="date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="send_to_admin" value="1" checked>
                        Send report to Admin immediately
                    </label>
                </div>
                <button type="submit" class="btn-primary btn-large">
                    <i class="fas fa-file-download"></i> Generate & Send Report
                </button>
            </form>
        </div>
        
        <div class="card mt-3">
            <h3>Quick Check: All Buses Status</h3>
            <button class="btn-secondary" onclick="checkAllBusesStatus()">
                <i class="fas fa-search"></i> Check All Buses
            </button>
            <div id="buses-status-result" class="mt-3"></div>
        </div>
    </section>

    <!-- Send Alert Section -->
    <section id="security-alert-section" class="section">
        <h2><i class="fas fa-exclamation-triangle"></i> Send Alert to Admin</h2>
        
        <div class="card">
            <form id="security-alert-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="sec-alert-type">Alert Type *</label>
                        <select id="sec-alert-type" name="alert_type" required>
                            <option value="">-- Select Type --</option>
                            <option value="Emergency">🆘 Emergency</option>
                            <option value="Issue">⚠️ Issue</option>
                            <option value="Report">📋 Report</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sec-alert-bus">Bus Number</label>
                        <input type="text" id="sec-alert-bus" name="bus_number">
                    </div>
                </div>
                <div class="form-group">
                    <label for="sec-alert-subject">Subject *</label>
                    <input type="text" id="sec-alert-subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="sec-alert-message">Details *</label>
                    <textarea id="sec-alert-message" name="message" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="send_sms" value="1" checked>
                        Send SMS to Admin
                    </label>
                </div>
                <button type="submit" class="btn-primary btn-large">
                    <i class="fas fa-paper-plane"></i> Send Alert
                </button>
            </form>
        </div>
    </section>

    <script>
    // Vehicle Movement Form
    document.getElementById('vehicle-movement-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch('php_api/log_vehicle_movement.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Movement logged successfully', 'success');
                if (result.km_traveled > 0) {
                    showToast(`KM Traveled: ${result.km_traveled} km`, 'info');
                }
                e.target.reset();
                document.getElementById('movement-time').value = new Date().toTimeString().slice(0, 5);
                loadMovementLog();
            } else {
                showToast(result?.message || 'Failed to log movement', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to log movement', 'error');
        }
    });

    // Security Report Form
    document.getElementById('security-report-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch('php_api/generate_security_report.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result?.success) {
                showToast('Report generated and sent successfully', 'success');
                // Show report summary
                const report = result.report;
                alert(`Report Summary:\n\nTotal Buses: ${report.total_buses}\nIn Campus: ${report.buses_in_campus}\nOutside: ${report.buses_outside}\nTotal KM: ${report.total_km_traveled} km`);
            } else {
                showToast(result?.message || 'Failed to generate report', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to generate report', 'error');
        }
    });

    // Check All Buses Status
    async function checkAllBusesStatus() {
        const resultDiv = document.getElementById('buses-status-result');
        resultDiv.innerHTML = '<p class="loading">Checking...</p>';
        
        try {
            const response = await fetch('php_api/check_all_buses_in_campus.php');
            const result = await response.json();
            
            if (result?.success) {
                let html = `
                    <div class="status-summary">
                        <h4>Bus Status Summary</h4>
                        <p><strong>Total Buses:</strong> ${result.total_buses}</p>
                        <p class="text-success"><strong>In Campus:</strong> ${result.in_campus}</p>
                        <p class="text-warning"><strong>Outside:</strong> ${result.outside}</p>
                        <p class="text-danger"><strong>Unknown:</strong> ${result.unknown}</p>
                        <p class="mt-2">${result.all_in_campus ? '✅ All buses are in campus' : '⚠️ Some buses are outside'}</p>
                    </div>
                `;
                
                if (result.bus_status && result.bus_status.length > 0) {
                    html += '<div class="bus-status-list"><h5>Detailed Status:</h5><ul>';
                    result.bus_status.forEach(bus => {
                        const statusClass = bus.status === 'In Campus' ? 'text-success' : bus.status === 'Outside' ? 'text-warning' : 'text-danger';
                        html += `<li><strong>${bus.bus_number}:</strong> <span class="${statusClass}">${bus.status}</span> (Last: ${bus.last_movement} at ${bus.last_time})</li>`;
                    });
                    html += '</ul></div>';
                }
                
                resultDiv.innerHTML = html;
            } else {
                resultDiv.innerHTML = '<p class="error">Failed to check status</p>';
            }
        } catch (error) {
            console.error('Error:', error);
            resultDiv.innerHTML = '<p class="error">Failed to check status</p>';
        }
    }

    // Security Alert Form
    document.getElementById('security-alert-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        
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
        }
    });

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'info' ? 'info-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Set current time on load
    document.addEventListener('DOMContentLoaded', () => {
        const timeInput = document.getElementById('movement-time');
        if (timeInput) {
            timeInput.value = new Date().toTimeString().slice(0, 5);
        }
    });
    </script>
</body>
</html>