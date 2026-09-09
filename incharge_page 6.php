<?php
// incharge_page.php - Transport In-charge Dashboard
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
$hour = date('G');
$greeting = ($hour < 12) ? 'Good Morning' : (($hour < 18) ? 'Good Afternoon' : 'Good Evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In-charge Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🚌 CTMS</h2>
                <p>In-charge Panel</p>
            </div>
            <nav class="sidebar-nav">
                <a href="#" class="nav-link active" data-section="overview">📊 Overview</a>
                <a href="#" class="nav-link" data-section="my-bus">🚌 My Bus</a>
                <a href="#" class="nav-link" data-section="driver-info">👨‍✈️ Driver Info</a>
                <a href="#" class="nav-link" data-section="route-details">🗺️ Route Details</a>
                <a href="#" class="nav-link" data-section="student-reports">📋 Student Reports</a>
                <a href="#" class="nav-link" data-section="track-bus">📍 Track Bus</a>
                <a href="#" class="nav-link" data-section="messages">✉️ Messages</a>
                <a href="#" class="nav-link" data-section="profile">👤 My Profile</a>
                <a href="#" class="nav-link" data-section="manage-users">👥 Manage Users</a>
                <a href="logout.php" class="nav-link logout">🚪 Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-bar">
                <h1 id="section-title">Dashboard Overview</h1>
                <div class="user-info">
                    <span><?php echo $greeting; ?>, <strong><?php echo $username; ?></strong></span>
                </div>
            </header>

            <div class="content-area">
                <!-- Overview Section -->
                <section id="overview-section" class="content-section active">
                    <h2>Welcome, <?php echo $username; ?>! 👋</h2>
                    <?php if ($assignedBus): ?>
                        <div class="info-card">
                            <h3>Your Assigned Bus: <?php echo htmlspecialchars($assignedBus); ?></h3>
                            <p>You are managing bus operations for this route.</p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            ⚠️ No bus assigned yet. Please contact the administrator.
                        </div>
                    <?php endif; ?>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3 id="total-students-stat">0</h3>
                            <p>Total Students</p>
                        </div>
                        <div class="stat-card">
                            <h3 id="total-stops-stat">0</h3>
                            <p>Route Stops</p>
                        </div>
                        <div class="stat-card">
                            <h3 id="bus-status-stat">Idle</h3>
                            <p>Bus Status</p>
                        </div>
                    </div>
                </section>

                <!-- My Bus Section -->
                <section id="my-bus-section" class="content-section">
                    <h2>My Bus Information</h2>
                    <div id="my-bus-content">
                        <div class="loading">Loading bus information...</div>
                    </div>
                </section>

                <!-- Driver Info Section -->
                <section id="driver-info-section" class="content-section">
                    <h2>Driver Information</h2>
                    <div id="driver-info-content">
                        <div class="loading">Loading driver information...</div>
                    </div>
                </section>

                <!-- Route Details Section -->
                <section id="route-details-section" class="content-section">
                    <h2>Route Details</h2>
                    <div id="route-details-content">
                        <div class="loading">Loading route details...</div>
                    </div>
                </section>

                <!-- Student Reports Section -->
                <section id="student-reports-section" class="content-section">
                    <h2>Student Reports</h2>
                    <div class="section-actions">
                        <button class="btn btn-primary" onclick="generateReport()">📊 Generate Report</button>
                        <button class="btn btn-success" onclick="exportReport('pdf')">📄 Export as PDF</button>
                        <button class="btn btn-info" onclick="exportReport('image')">🖼️ Export as Image</button>
                        <button class="btn btn-secondary" onclick="shareReport()">📤 Share Report</button>
                    </div>
                    <div id="student-reports-content">
                        <div class="info-message">Click "Generate Report" to create student attendance report</div>
                    </div>
                </section>

                <!-- Track Bus Section -->
                <section id="track-bus-section" class="content-section">
                    <h2>Track Bus Location</h2>
                    <div class="map-controls">
                        <button class="btn btn-primary" onclick="refreshBusLocation()">🔄 Refresh Location</button>
                        <button class="btn btn-success" onclick="centerMapOnBus()">🎯 Center on Bus</button>
                    </div>
                    <div id="map-container" style="height: 500px; margin-top: 15px; border-radius: 8px; overflow: hidden;"></div>
                </section>

                <!-- Messages Section -->
                <section id="messages-section" class="content-section">
                    <h2>Messages</h2>
                    <div class="tabs-container">
                        <button class="tab-btn active" onclick="switchMessageTab('inbox')">📥 Inbox</button>
                        <button class="tab-btn" onclick="switchMessageTab('sent')">📤 Sent</button>
                        <button class="tab-btn" onclick="switchMessageTab('compose')">✏️ Compose</button>
                    </div>
                    
                    <div id="inbox-tab" class="tab-content active">
                        <div id="inbox-messages"><div class="loading">Loading messages...</div></div>
                    </div>
                    
                    <div id="sent-tab" class="tab-content">
                        <div id="sent-messages"><div class="loading">Loading sent messages...</div></div>
                    </div>
                    
                    <div id="compose-tab" class="tab-content">
                        <form id="compose-message-form" class="form-container">
                            <div class="form-group">
                                <label>Recipient Role:</label>
                                <select id="recipient-role" required onchange="loadRecipients()">
                                    <option value="">Select Role</option>
                                    <option value="Admin">Admin</option>
                                    <option value="Driver">Driver</option>
                                    <option value="Security">Security</option>
                                    <option value="Student">Student</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Recipient:</label>
                                <select id="message-recipient" required>
                                    <option value="">Select recipient role first</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Subject:</label>
                                <input type="text" id="message-subject" required>
                            </div>
                            <div class="form-group">
                                <label>Message:</label>
                                <textarea id="message-content" rows="6" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Send Message</button>
                        </form>
                    </div>
                </section>

                <!-- Profile Section -->
                <section id="profile-section" class="content-section">
                    <div class="profile-header">
                        <h2>My Profile</h2>
                        <button id="edit-profile-btn" class="btn btn-primary" onclick="toggleProfileEdit()">Edit Profile</button>
                        <button id="save-profile-btn" class="btn btn-success" onclick="saveProfile()" style="display: none;">Save Changes</button>
                        <button id="cancel-edit-btn" class="btn btn-secondary" onclick="cancelProfileEdit()" style="display: none;">Cancel</button>
                    </div>
                    
                    <div id="profile-view" class="profile-grid">
                        <div class="loading">Loading profile...</div>
                    </div>
                    
                    <form id="profile-edit-form" class="form-container" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Username:</label>
                                <input type="text" id="edit-username" readonly>
                            </div>
                            <div class="form-group">
                                <label>Full Name:</label>
                                <input type="text" id="edit-full-name" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email:</label>
                                <input type="email" id="edit-email" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number (Optional):</label>
                                <input type="tel" id="edit-phone">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Address:</label>
                            <textarea id="edit-address" rows="3"></textarea>
                        </div>
                    </form>
                </section>

                <!-- Manage Users Section -->
                <section id="manage-users-section" class="content-section">
                    <h2>Manage Users</h2>
                    <div class="section-actions">
                        <label>Filter by Role:</label>
                        <select id="user-role-filter" onchange="filterUsers()">
                            <option value="">All Roles</option>
                            <option value="Driver">Drivers</option>
                            <option value="Security">Security</option>
                            <option value="Student">Students</option>
                        </select>
                    </div>
                    <div id="users-table-container">
                        <table class="data-table sortable" id="users-table">
                            <thead>
                                <tr>
                                    <th onclick="sortUsersTable(0)">Username ↕</th>
                                    <th onclick="sortUsersTable(1)">Full Name ↕</th>
                                    <th onclick="sortUsersTable(2)">Role ↕</th>
                                    <th onclick="sortUsersTable(3)">Email ↕</th>
                                    <th onclick="sortUsersTable(4)">Phone ↕</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <tr><td colspan="6" class="loading">Loading users...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <script src="script.js"></script>
    <script>
        // In-charge specific initialization
        let busMap = null;
        let busMarker = null;
        let currentTab = 'inbox';
        let allUsers = [];
        let sortDirection = {};

        document.addEventListener('DOMContentLoaded', function() {
            initNavigation();
            loadOverviewStats();
            loadMessages('inbox');
            loadProfile();
            loadAllUsers();
        });

        // Navigation
        function initNavigation() {
            const navLinks = document.querySelectorAll('.nav-link[data-section]');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const section = this.dataset.section;
                    showSection(section);
                });
            });
        }

        function showSection(sectionName) {
            // Update nav links
            document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
            document.querySelector(`[data-section="${sectionName}"]`)?.classList.add('active');

            // Update sections
            document.querySelectorAll('.content-section').forEach(section => section.classList.remove('active'));
            document.getElementById(`${sectionName}-section`)?.classList.add('active');

            // Update title
            const titles = {
                'overview': 'Dashboard Overview',
                'my-bus': 'My Bus Information',
                'driver-info': 'Driver Information',
                'route-details': 'Route Details',
                'student-reports': 'Student Reports',
                'track-bus': 'Track Bus',
                'messages': 'Messages',
                'profile': 'My Profile',
                'manage-users': 'Manage Users'
            };
            document.getElementById('section-title').textContent = titles[sectionName] || 'Dashboard';

            // Load section-specific data
            if (sectionName === 'my-bus') loadMyBus();
            if (sectionName === 'driver-info') loadDriverInfo();
            if (sectionName === 'route-details') loadRouteDetails();
            if (sectionName === 'track-bus') initBusTracking();
        }

        // Overview Stats
        async function loadOverviewStats() {
            try {
                const response = await fetch('php_api/get_incharge_stats.php');
                const data = await response.json();
                
                document.getElementById('total-students-stat').textContent = data.total_students || 0;
                document.getElementById('total-stops-stat').textContent = data.total_stops || 0;
                document.getElementById('bus-status-stat').textContent = data.bus_status || 'Idle';
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }

        // My Bus Section
        async function loadMyBus() {
            try {
                const response = await fetch('php_api/get_my_bus.php');
                const data = await response.json();
                
                if (data.success && data.bus) {
                    const bus = data.bus;
                    document.getElementById('my-bus-content').innerHTML = `
                        <div class="info-card">
                            <div class="card-header">
                                <h3>🚌 ${bus.bus_number}</h3>
                                <button class="btn btn-sm btn-primary" onclick="editBusInfo()">Edit</button>
                            </div>
                            <div class="info-grid" id="bus-info-display">
                                <div class="info-item"><strong>Capacity:</strong> ${bus.capacity} students</div>
                                <div class="info-item"><strong>Model:</strong> ${bus.model || 'N/A'}</div>
                                <div class="info-item"><strong>Registration:</strong> ${bus.registration || 'N/A'}</div>
                                <div class="info-item"><strong>Status:</strong> <span class="badge ${bus.status === 'Active' ? 'badge-success' : 'badge-secondary'}">${bus.status}</span></div>
                            </div>
                            <form id="bus-edit-form" style="display: none;" class="form-container">
                                <div class="form-group">
                                    <label>Capacity:</label>
                                    <input type="number" id="bus-capacity" value="${bus.capacity}" required>
                                </div>
                                <div class="form-group">
                                    <label>Model:</label>
                                    <input type="text" id="bus-model" value="${bus.model || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Registration Number:</label>
                                    <input type="text" id="bus-registration" value="${bus.registration || ''}">
                                </div>
                                <div class="form-actions">
                                    <button type="button" class="btn btn-success" onclick="saveBusInfo()">Save</button>
                                    <button type="button" class="btn btn-secondary" onclick="cancelBusEdit()">Cancel</button>
                                </div>
                            </form>
                        </div>
                    `;
                } else {
                    document.getElementById('my-bus-content').innerHTML = '<div class="alert alert-warning">No bus assigned</div>';
                }
            } catch (error) {
                console.error('Error loading bus:', error);
                document.getElementById('my-bus-content').innerHTML = '<div class="alert alert-danger">Error loading bus information</div>';
            }
        }

        function editBusInfo() {
            document.getElementById('bus-info-display').style.display = 'none';
            document.getElementById('bus-edit-form').style.display = 'block';
        }

        function cancelBusEdit() {
            document.getElementById('bus-info-display').style.display = 'grid';
            document.getElementById('bus-edit-form').style.display = 'none';
        }

        async function saveBusInfo() {
            const capacity = document.getElementById('bus-capacity').value;
            const model = document.getElementById('bus-model').value;
            const registration = document.getElementById('bus-registration').value;

            try {
                const response = await fetch('php_api/update_my_bus.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `capacity=${capacity}&model=${encodeURIComponent(model)}&registration=${encodeURIComponent(registration)}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Bus information updated successfully');
                    loadMyBus();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error updating bus:', error);
                alert('❌ Error updating bus information');
            }
        }

        // Driver Info Section
        async function loadDriverInfo() {
            try {
                const response = await fetch('php_api/get_my_driver.php');
                const data = await response.json();
                
                if (data.success && data.driver) {
                    const driver = data.driver;
                    document.getElementById('driver-info-content').innerHTML = `
                        <div class="info-card">
                            <div class="card-header">
                                <h3>👨‍✈️ ${driver.full_name}</h3>
                                <button class="btn btn-sm btn-primary" onclick="editDriverInfo()">Edit</button>
                            </div>
                            <div class="info-grid" id="driver-info-display">
                                <div class="info-item"><strong>Username:</strong> ${driver.username}</div>
                                <div class="info-item"><strong>Email:</strong> ${driver.email}</div>
                                <div class="info-item"><strong>Phone:</strong> ${driver.phone_number || 'N/A'}</div>
                                <div class="info-item"><strong>License:</strong> ${driver.license_number || 'N/A'}</div>
                                <div class="info-item"><strong>Experience:</strong> ${driver.experience || 'N/A'}</div>
                                <div class="info-item"><strong>Status:</strong> <span class="badge badge-success">Active</span></div>
                            </div>
                            <form id="driver-edit-form" style="display: none;" class="form-container">
                                <div class="form-group">
                                    <label>License Number:</label>
                                    <input type="text" id="driver-license" value="${driver.license_number || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Years of Experience:</label>
                                    <input type="number" id="driver-experience" value="${driver.experience || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Phone:</label>
                                    <input type="tel" id="driver-phone" value="${driver.phone_number || ''}">
                                </div>
                                <div class="form-actions">
                                    <button type="button" class="btn btn-success" onclick="saveDriverInfo()">Save</button>
                                    <button type="button" class="btn btn-secondary" onclick="cancelDriverEdit()">Cancel</button>
                                </div>
                            </form>
                        </div>
                    `;
                } else {
                    document.getElementById('driver-info-content').innerHTML = '<div class="alert alert-warning">No driver assigned to your bus</div>';
                }
            } catch (error) {
                console.error('Error loading driver:', error);
                document.getElementById('driver-info-content').innerHTML = '<div class="alert alert-danger">Error loading driver information</div>';
            }
        }

        function editDriverInfo() {
            document.getElementById('driver-info-display').style.display = 'none';
            document.getElementById('driver-edit-form').style.display = 'block';
        }

        function cancelDriverEdit() {
            document.getElementById('driver-info-display').style.display = 'grid';
            document.getElementById('driver-edit-form').style.display = 'none';
        }

        async function saveDriverInfo() {
            const license = document.getElementById('driver-license').value;
            const experience = document.getElementById('driver-experience').value;
            const phone = document.getElementById('driver-phone').value;

            try {
                const response = await fetch('php_api/update_my_driver.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `license=${encodeURIComponent(license)}&experience=${experience}&phone=${encodeURIComponent(phone)}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Driver information updated successfully');
                    loadDriverInfo();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error updating driver:', error);
                alert('❌ Error updating driver information');
            }
        }

        // Route Details Section
        async function loadRouteDetails() {
            try {
                const response = await fetch('php_api/get_my_route.php');
                const data = await response.json();
                
                if (data.success && data.route) {
                    const route = data.route;
                    document.getElementById('route-details-content').innerHTML = `
                        <div class="info-card">
                            <div class="card-header">
                                <h3>🗺️ ${route.route_name}</h3>
                                <button class="btn btn-sm btn-primary" onclick="editRouteDetails()">Edit</button>
                            </div>
                            <div class="info-grid" id="route-info-display">
                                <div class="info-item"><strong>Start Point:</strong> ${route.start_point}</div>
                                <div class="info-item"><strong>End Point:</strong> ${route.end_point}</div>
                                <div class="info-item"><strong>Distance:</strong> ${route.distance || 'N/A'} km</div>
                                <div class="info-item"><strong>Duration:</strong> ${route.duration || 'N/A'} mins</div>
                            </div>
                            <h4 style="margin-top: 20px;">Route Stops:</h4>
                            <div id="route-stops-display">
                                ${route.stops && route.stops.length > 0 ? route.stops.map((stop, i) => `
                                    <div class="stop-item">
                                        <strong>Stop ${i + 1}:</strong> ${stop.name} (${stop.time || 'N/A'})
                                    </div>
                                `).join('') : '<p>No stops defined</p>'}
                            </div>
                            <form id="route-edit-form" style="display: none;" class="form-container">
                                <div class="form-group">
                                    <label>Distance (km):</label>
                                    <input type="number" step="0.1" id="route-distance" value="${route.distance || ''}">
                                </div>
                                <div class="form-group">
                                    <label>Duration (minutes):</label>
                                    <input type="number" id="route-duration" value="${route.duration || ''}">
                                </div>
                                <div class="form-actions">
                                    <button type="button" class="btn btn-success" onclick="saveRouteDetails()">Save</button>
                                    <button type="button" class="btn btn-secondary" onclick="cancelRouteEdit()">Cancel</button>
                                </div>
                            </form>
                        </div>
                    `;
                } else {
                    document.getElementById('route-details-content').innerHTML = '<div class="alert alert-warning">No route assigned</div>';
                }
            } catch (error) {
                console.error('Error loading route:', error);
                document.getElementById('route-details-content').innerHTML = '<div class="alert alert-danger">Error loading route details</div>';
            }
        }

        function editRouteDetails() {
            document.getElementById('route-info-display').style.display = 'none';
            document.getElementById('route-stops-display').style.display = 'none';
            document.getElementById('route-edit-form').style.display = 'block';
        }

        function cancelRouteEdit() {
            document.getElementById('route-info-display').style.display = 'grid';
            document.getElementById('route-stops-display').style.display = 'block';
            document.getElementById('route-edit-form').style.display = 'none';
        }

        async function saveRouteDetails() {
            const distance = document.getElementById('route-distance').value;
            const duration = document.getElementById('route-duration').value;

            try {
                const response = await fetch('php_api/update_my_route.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `distance=${distance}&duration=${duration}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Route details updated successfully');
                    loadRouteDetails();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error updating route:', error);
                alert('❌ Error updating route details');
            }
        }

        // Student Reports
        async function generateReport() {
            try {
                const response = await fetch('php_api/get_student_report.php');
                const data = await response.json();
                
                if (data.success && data.students) {
                    let html = `
                        <div id="report-content" class="report-container">
                            <h3>Student Attendance Report</h3>
                            <p><strong>Generated:</strong> ${new Date().toLocaleString()}</p>
                            <p><strong>Total Students:</strong> ${data.students.length}</p>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Reg No</th>
                                        <th>Name</th>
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
                                <td>${student.full_name}</td>
                                <td>${student.stop || 'N/A'}</td>
                                <td><span class="badge badge-success">Active</span></td>
                            </tr>
                        `;
                    });
                    
                    html += `
                                </tbody>
                            </table>
                        </div>
                    `;
                    
                    document.getElementById('student-reports-content').innerHTML = html;
                } else {
                    document.getElementById('student-reports-content').innerHTML = '<div class="alert alert-warning">No students found</div>';
                }
            } catch (error) {
                console.error('Error generating report:', error);
                alert('❌ Error generating report');
            }
        }

        async function exportReport(format) {
            const reportContent = document.getElementById('report-content');
            if (!reportContent) {
                alert('Please generate a report first!');
                return;
            }

            if (format === 'pdf') {
                const { jsPDF } = window.jspdf;
                const pdf = new jsPDF();
                
                html2canvas(reportContent).then(canvas => {
                    const imgData = canvas.toDataURL('image/png');
                    const imgWidth = 190;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    
                    pdf.addImage(imgData, 'PNG', 10, 10, imgWidth, imgHeight);
                    pdf.save('student-report.pdf');
                    alert('✅ PDF exported successfully!');
                });
            } else if (format === 'image') {
                html2canvas(reportContent).then(canvas => {
                    canvas.toBlob(blob => {
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = 'student-report.png';
                        a.click();
                        URL.revokeObjectURL(url);
                        alert('✅ Image exported successfully!');
                    });
                });
            }
        }

        async function shareReport() {
            const reportContent = document.getElementById('report-content');
            if (!reportContent) {
                alert('Please generate a report first!');
                return;
            }

            html2canvas(reportContent).then(async canvas => {
                canvas.toBlob(async blob => {
                    const file = new File([blob], 'student-report.png', { type: 'image/png' });
                    
                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: 'Student Report',
                                text: 'College Transport Student Report',
                                files: [file]
                            });
                            alert('✅ Report shared successfully!');
                        } catch (error) {
                            if (error.name !== 'AbortError') {
                                console.error('Share error:', error);
                                alert('❌ Error sharing report');
                            }
                        }
                    } else {
                        alert('❌ Sharing not supported on this device');
                    }
                });
            });
        }

        // Bus Tracking
        function initBusTracking() {
            if (!busMap) {
                setTimeout(() => {
                    busMap = L.map('map-container').setView([20.5937, 78.9629], 5);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors'
                    }).addTo(busMap);
                    
                    loadBusLocation();
                    setInterval(loadBusLocation, 30000);
                }, 100);
            }
        }

        async function loadBusLocation() {
            try {
                const response = await fetch('php_api/get_my_bus_location.php');
                const data = await response.json();
                
                if (data.success && data.location) {
                    const { latitude, longitude } = data.location;
                    
                    if (busMarker) {
                        busMarker.setLatLng([latitude, longitude]);
                    } else {
                        busMarker = L.marker([latitude, longitude], {
                            icon: L.divIcon({
                                className: 'bus-marker',
                                html: '🚌',
                                iconSize: [30, 30]
                            })
                        }).addTo(busMap);
                        busMarker.bindPopup(`<b>Your Bus</b><br>Last updated: ${new Date().toLocaleTimeString()}`);
                    }
                    
                    busMap.setView([latitude, longitude], 13);
                } else {
                    console.log('No GPS location available');
                }
            } catch (error) {
                console.error('Error loading bus location:', error);
            }
        }

        function refreshBusLocation() {
            loadBusLocation();
            alert('🔄 Location refreshed');
        }

        function centerMapOnBus() {
            if (busMarker) {
                busMap.setView(busMarker.getLatLng(), 15);
            } else {
                alert('Bus location not available');
            }
        }

        // Messages
        function switchMessageTab(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            event.target.classList.add('active');
            document.getElementById(`${tab}-tab`).classList.add('active');
            
            if (tab === 'inbox') loadMessages('inbox');
            if (tab === 'sent') loadMessages('sent');
        }

        async function loadMessages(type) {
            const container = type === 'inbox' ? 'inbox-messages' : 'sent-messages';
            document.getElementById(container).innerHTML = '<div class="loading">Loading messages...</div>';
            
            try {
                const response = await fetch(`php_api/get_messages.php?type=${type}`);
                const messages = await response.json();
                
                if (messages.length === 0) {
                    document.getElementById(container).innerHTML = '<div class="info-message">No messages found</div>';
                    return;
                }
                
                let html = '';
                messages.forEach(msg => {
                    html += `
                        <div class="message-card ${msg.read ? '' : 'unread'}">
                            <div class="message-header">
                                <strong>${type === 'inbox' ? 'From' : 'To'}: ${type === 'inbox' ? msg.sender_name : msg.recipient_name}</strong>
                                <span class="message-role">(${type === 'inbox' ? msg.sender_role : msg.recipient_role})</span>
                                <span class="message-date">${msg.sent_at}</span>
                            </div>
                            <div class="message-subject"><strong>${msg.subject}</strong></div>
                            <div class="message-body">${msg.message}</div>
                            <div class="message-actions">
                                ${type === 'inbox' && !msg.read ? `<button class="btn-sm btn-primary" onclick="markAsRead('${msg._id}')">Mark as Read</button>` : ''}
                                <button class="btn-sm btn-danger" onclick="deleteMessage('${msg._id}', '${type}')">Delete</button>
                            </div>
                        </div>
                    `;
                });
                
                document.getElementById(container).innerHTML = html;
            } catch (error) {
                console.error('Error loading messages:', error);
                document.getElementById(container).innerHTML = '<div class="alert alert-danger">Error loading messages</div>';
            }
        }

        async function markAsRead(messageId) {
            try {
                const response = await fetch('php_api/mark_message_read.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `message_id=${messageId}`
                });
                
                const result = await response.json();
                if (result.success) {
                    loadMessages('inbox');
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error marking message:', error);
            }
        }

        async function deleteMessage(messageId, type) {
            if (!confirm('Are you sure you want to delete this message?')) return;
            
            try {
                const response = await fetch('php_api/delete_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `id=${messageId}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Message deleted');
                    loadMessages(type);
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error deleting message:', error);
            }
        }

        document.getElementById('compose-message-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const recipient = document.getElementById('message-recipient').value;
            const subject = document.getElementById('message-subject').value;
            const message = document.getElementById('message-content').value;
            
            try {
                const response = await fetch('php_api/send_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `recipient_id=${recipient}&subject=${encodeURIComponent(subject)}&message=${encodeURIComponent(message)}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Message sent successfully');
                    this.reset();
                    document.getElementById('message-recipient').innerHTML = '<option value="">Select recipient role first</option>';
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error sending message:', error);
                alert('❌ Error sending message');
            }
        });

        async function loadRecipients() {
            const role = document.getElementById('recipient-role').value;
            const select = document.getElementById('message-recipient');
            
            if (!role) {
                select.innerHTML = '<option value="">Select recipient role first</option>';
                return;
            }
            
            select.innerHTML = '<option value="">Loading...</option>';
            
            try {
                const response = await fetch(`php_api/get_users_by_role.php?role=${role}`);
                const users = await response.json();
                
                if (users.length === 0) {
                    select.innerHTML = '<option value="">No users found</option>';
                    return;
                }
                
                select.innerHTML = '<option value="">Select Recipient</option>';
                users.forEach(user => {
                    select.innerHTML += `<option value="${user._id}">${user.full_name} (${user.username})</option>`;
                });
            } catch (error) {
                console.error('Error loading recipients:', error);
                select.innerHTML = '<option value="">Error loading users</option>';
            }
        }

        // Profile Management
        async function loadProfile() {
            try {
                const response = await fetch('php_api/get_profile.php');
                const data = await response.json();
                
                if (data.success && data.user) {
                    const user = data.user;
                    
                    document.getElementById('profile-view').innerHTML = `
                        <div class="profile-item">
                            <strong>Username:</strong>
                            <p>${user.username}</p>
                        </div>
                        <div class="profile-item">
                            <strong>Full Name:</strong>
                            <p>${user.full_name}</p>
                        </div>
                        <div class="profile-item">
                            <strong>Email:</strong>
                            <p>${user.email}</p>
                        </div>
                        <div class="profile-item">
                            <strong>Phone:</strong>
                            <p>${user.phone_number || 'Not provided'}</p>
                        </div>
                        <div class="profile-item">
                            <strong>Role:</strong>
                            <p><span class="role-badge">${user.user_role}</span></p>
                        </div>
                        <div class="profile-item">
                            <strong>Assigned Bus:</strong>
                            <p>${user.busNumber || 'Not assigned'}</p>
                        </div>
                        <div class="profile-item">
                            <strong>Address:</strong>
                            <p>${user.address || 'Not provided'}</p>
                        </div>
                    `;
                    
                    document.getElementById('edit-username').value = user.username;
                    document.getElementById('edit-full-name').value = user.full_name;
                    document.getElementById('edit-email').value = user.email;
                    document.getElementById('edit-phone').value = user.phone_number || '';
                    document.getElementById('edit-address').value = user.address || '';
                }
            } catch (error) {
                console.error('Error loading profile:', error);
            }
        }

        function toggleProfileEdit() {
            document.getElementById('profile-view').style.display = 'none';
            document.getElementById('profile-edit-form').style.display = 'block';
            document.getElementById('edit-profile-btn').style.display = 'none';
            document.getElementById('save-profile-btn').style.display = 'inline-block';
            document.getElementById('cancel-edit-btn').style.display = 'inline-block';
        }

        function cancelProfileEdit() {
            document.getElementById('profile-view').style.display = 'grid';
            document.getElementById('profile-edit-form').style.display = 'none';
            document.getElementById('edit-profile-btn').style.display = 'inline-block';
            document.getElementById('save-profile-btn').style.display = 'none';
            document.getElementById('cancel-edit-btn').style.display = 'none';
            loadProfile();
        }

        async function saveProfile() {
            const fullName = document.getElementById('edit-full-name').value;
            const email = document.getElementById('edit-email').value;
            const phone = document.getElementById('edit-phone').value;
            const address = document.getElementById('edit-address').value;
            
            try {
                const response = await fetch('php_api/update_profile.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `full_name=${encodeURIComponent(fullName)}&email=${encodeURIComponent(email)}&phone_number=${encodeURIComponent(phone)}&address=${encodeURIComponent(address)}`
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ Profile updated successfully');
                    cancelProfileEdit();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                console.error('Error updating profile:', error);
                alert('❌ Error updating profile');
            }
        }

        // Manage Users
        async function loadAllUsers() {
            try {
                const response = await fetch('php_api/get_manageable_users.php');
                const users = await response.json();
                allUsers = users;
                displayUsers(users);
            } catch (error) {
                console.error('Error loading users:', error);
            }
        }

        function filterUsers() {
            const role = document.getElementById('user-role-filter').value;
            const filtered = role ? allUsers.filter(u => u.user_role === role) : allUsers;
            displayUsers(filtered);
        }

        function displayUsers(users) {
            const tbody = document.getElementById('users-table-body');
            
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="info-message">No users found</td></tr>';
                return;
            }
            
            let html = '';
            users.forEach(user => {
                html += `
                    <tr>
                        <td>${user.username}</td>
                        <td>${user.full_name}</td>
                        <td><span class="role-badge">${user.user_role}</span></td>
                        <td>${user.email}</td>
                        <td>${user.phone_number || 'N/A'}</td>
                        <td>
                            <button class="btn-sm btn-primary" onclick="viewUser('${user._id}')">View</button>
                        </td>
                    </tr>
                `;
            });
            
            tbody.innerHTML = html;
        }

        function sortUsersTable(columnIndex) {
            const tbody = document.getElementById('users-table-body');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            const key = sortDirection[columnIndex] || 'asc';
            sortDirection[columnIndex] = key === 'asc' ? 'desc' : 'asc';
            
            rows.sort((a, b) => {
                const aText = a.cells[columnIndex].textContent.trim();
                const bText = b.cells[columnIndex].textContent.trim();
                
                if (key === 'asc') {
                    return aText.localeCompare(bText);
                } else {
                    return bText.localeCompare(aText);
                }
            });
            
            tbody.innerHTML = '';
            rows.forEach(row => tbody.appendChild(row));
        }

        function viewUser(userId) {
            const user = allUsers.find(u => u._id === userId);
            if (user) {
                alert(`User Details:\n\nUsername: ${user.username}\nName: ${user.full_name}\nRole: ${user.user_role}\nEmail: ${user.email}\nPhone: ${user.phone_number || 'N/A'}`);
            }
        }
    </script>
</body>
</html>
                    