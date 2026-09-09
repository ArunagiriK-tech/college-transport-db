<?php
// student_page.php - Student Dashboard
require_once 'config.php';

// Check if user is logged in and is Student
if (!isLoggedIn() || !hasRole('Student')) {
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

// Get student details
try {
    $user = $usersCollection->findOne(['username' => $username]);
    $studentId = $user['studentId'] ?? 'Not Provided';
    $routeId = $user['routeId'] ?? null;
    
    // Get route details if assigned
    $routeDetails = null;
    $busDetails = null;
    $driverDetails = null;
    $inchargeDetails = null;
    
    if ($routeId) {
        $routeDetails = $routesCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($routeId)]);
        
        // Get allocation for this route
        if ($routeDetails) {
            $allocation = $allocationsCollection->findOne(['route_id' => new MongoDB\BSON\ObjectId($routeId)]);
            
            if ($allocation) {
                // Get bus details
                $busDetails = $busesCollection->findOne(['_id' => $allocation['bus_id']]);
                
                // Get driver details
                $driverDetails = $driversCollection->findOne(['_id' => $allocation['driver_id']]);
                
                // Get incharge details
                if (isset($allocation['incharge_id'])) {
                    $inchargeDetails = $usersCollection->findOne(['_id' => $allocation['incharge_id']]);
                }
            }
        }
    }
} catch (Exception $e) {
    error_log("Error fetching student details: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
</head>
<body class="dashboard-body">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h1><i class="fas fa-graduation-cap"></i> CTMS</h1>
            <p class="sidebar-subtitle">Student Panel</p>
        </div>
        <nav class="sidebar-nav">
            <button class="nav-btn active" data-target="overview-section">
                <i class="fas fa-home"></i> 
                <span>Home</span>
            </button>
            <button class="nav-btn" data-target="route-section">
                <i class="fas fa-route"></i> 
                <span>My Route</span>
            </button>
            <button class="nav-btn" data-target="bus-section">
                <i class="fas fa-bus"></i> 
                <span>Bus Details</span>
            </button>
            <button class="nav-btn" data-target="track-section">
                <i class="fas fa-map-marker-alt"></i> 
                <span>Track Bus</span>
            </button>
            <button class="nav-btn" data-target="contact-section">
                <i class="fas fa-phone-alt"></i> 
                <span>Contacts</span>
            </button>
            <button class="nav-btn" data-target="notifications-section" id="notification-btn-student">
                <i class="fas fa-bell"></i> 
                <span>Notifications</span>
                <span class="notification-badge" id="notification-badge-student" style="display: none;">0</span>
            </button>
            <button class="nav-btn" data-target="suggestions-section">
                <i class="fas fa-lightbulb"></i> 
                <span>Suggestions</span>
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
                    <span class="badge-info"><i class="fas fa-id-badge"></i> <?= $studentId ?></span>
                    <?php if ($routeDetails): ?>
                        <span class="badge-info"><i class="fas fa-route"></i> <?= $routeDetails['route_name'] ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- Content Body -->
        <div class="content-body">
            
            <!-- Overview Section -->
            <section id="overview-section" class="section active">
                <h2><i class="fas fa-home"></i> Welcome to College Transport Management System</h2>
                
                <?php if (!$routeDetails): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>No Route Assigned</strong>
                        <p>You haven't been assigned to any route yet. Please contact the transport office or update your profile.</p>
                    </div>
                    
                    <div class="card">
                        <h3>Update Your Route</h3>
                        <form id="update-route-form" class="form-horizontal">
                            <div class="form-group">
                                <label for="select-route">Select Your Route *</label>
                                <select id="select-route" name="route_id" required>
                                    <option value="">-- Select Route --</option>
                                    <?php
                                    try {
                                        $routes = $routesCollection->find([], ['sort' => ['route_name' => 1]]);
                                        foreach ($routes as $route) {
                                            echo '<option value="' . $route['_id'] . '">' . 
                                                 htmlspecialchars($route['route_name']) . ' - ' . 
                                                 htmlspecialchars($route['area_coverage']) . 
                                                 '</option>';
                                        }
                                    } catch (Exception $e) {
                                        error_log("Error loading routes: " . $e->getMessage());
                                    }
                                    ?>
                                </select>
                            </div>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i> Update Route
                            </button>
                        </form>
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
                                <p>Your Bus</p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="stat-card">
                            <div class="stat-icon route-icon">
                                <i class="fas fa-route"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $routeDetails['route_name'] ?></h3>
                                <p>Your Route</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon capacity-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $routeDetails['student_count'] ?? 0 ?></h3>
                                <p>Total Students</p>
                            </div>
                        </div>
                        
                        <?php if ($busDetails): ?>
                        <div class="stat-card">
                            <div class="stat-icon status-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?= $busDetails['status'] ?? 'Unknown' ?></h3>
                                <p>Bus Status</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-cards-grid">
                        <div class="info-card">
                            <h3><i class="fas fa-clock"></i> Bus Timings (Approximate)</h3>
                            <ul>
                                <li><strong>Morning Pickup:</strong> Varies by stop (Check route details)</li>
                                <li><strong>College Arrival:</strong> Before 8:30 AM</li>
                                <li><strong>Evening Departure:</strong> 4:00 PM onwards</li>
                                <li><strong>Return:</strong> Varies by route</li>
                            </ul>
                        </div>
                        
                        <div class="info-card">
                            <h3><i class="fas fa-info-circle"></i> Important Information</h3>
                            <ul>
                                <li>Always carry your student ID card</li>
                                <li>Be at the stop 5 minutes before pickup time</li>
                                <li>Follow bus rules and driver instructions</li>
                                <li>Report any issues to transport in-charge</li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Route Section -->
            <section id="route-section" class="section">
                <h2><i class="fas fa-route"></i> My Route Details</h2>
                
                <?php if ($routeDetails): ?>
                    <div class="card">
                        <div class="route-header">
                            <h3><?= $routeDetails['route_name'] ?></h3>
                            <span class="badge"><?= $routeDetails['student_count'] ?> Students</span>
                        </div>
                        
                        <div class="route-stops">
                            <h4>Route Stops:</h4>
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
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No route assigned yet. Please update your route from the Home section.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Bus Section -->
            <section id="bus-section" class="section">
                <h2><i class="fas fa-bus"></i> Bus Information</h2>
                
                <?php if ($busDetails): ?>
                    <div class="card">
                        <div class="detail-grid">
                            <div class="detail-item">
                                <label>Bus Number:</label>
                                <strong><?= $busDetails['bus_number'] ?></strong>
                            </div>
                            <div class="detail-item">
                                <label>Seating Capacity:</label>
                                <strong><?= $busDetails['capacity'] ?> seats</strong>
                            </div>
                            <div class="detail-item">
                                <label>Current Status:</label>
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $busDetails['status'])) ?>">
                                    <?= $busDetails['status'] ?>
                                </span>
                            </div>
                            <?php if ($driverDetails): ?>
                            <div class="detail-item">
                                <label>Driver Name:</label>
                                <strong><?= $driverDetails['name'] ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Bus information not available. Please ensure you have a route assigned.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Track Bus Section -->
            <section id="track-section" class="section">
                <h2><i class="fas fa-map-marker-alt"></i> Track Your Bus</h2>
                
                <?php if ($busDetails): ?>
                    <div class="card">
                        <div id="map-student" style="height: 500px; border-radius: 8px; border: 1px solid #e5e7eb;"></div>
                        <p class="map-info mt-3">
                            <i class="fas fa-info-circle"></i> 
                            Live location of your bus (<?= $busDetails['bus_number'] ?>). Updates every 15 seconds.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        GPS tracking not available. Please ensure you have a route and bus assigned.
                    </div>
                <?php endif; ?>
            </section>
            
            <!-- Contact Section -->
            <section id="contact-section" class="section">
                <h2><i class="fas fa-phone-alt"></i> Contact Information</h2>
                
                <div class="info-cards-grid">
                    <?php if ($driverDetails): ?>
                    <div class="info-card">
                        <h3><i class="fas fa-id-card"></i> Driver Details</h3>
                        <ul>
                            <li><strong>Name:</strong> <?= $driverDetails['name'] ?></li>
                            <li><strong>Contact:</strong> +91-XXXXXXXXXX</li>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($inchargeDetails): ?>
                    <div class="info-card">
                        <h3><i class="fas fa-user-shield"></i> Transport In-charge</h3>
                        <ul>
                            <li><strong>Name:</strong> <?= $inchargeDetails['username'] ?></li>
                            <li><strong>Department:</strong> <?= $inchargeDetails['department'] ?? 'N/A' ?></li>
                            <li><strong>Contact:</strong> +91-XXXXXXXXXX</li>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-card">
                        <h3><i class="fas fa-building"></i> Transport Office</h3>
                        <ul>
                            <li><strong>Phone:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Email:</strong> transport@college.edu</li>
                            <li><strong>Office Hours:</strong> 8:00 AM - 5:00 PM</li>
                        </ul>
                    </div>
                    
                    <div class="info-card">
                        <h3><i class="fas fa-exclamation-triangle"></i> Emergency Contacts</h3>
                        <ul>
                            <li><strong>Security:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Admin Office:</strong> +91-XXXXXXXXXX</li>
                            <li><strong>Ambulance:</strong> 108</li>
                            <li><strong>Police:</strong> 100</li>
                        </ul>
                    </div>
                </div>
            </section>
            
            <!-- Notifications Section -->
            <section id="notifications-section" class="section">
                <h2><i class="fas fa-bell"></i> Notifications</h2>
                <div class="notification-container">
                    <ul id="notification-list-student" class="notification-list">
                        <li class="loading">Loading notifications...</li>
                    </ul>
                </div>
            </section>

        </div>
    </main>
    
    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Student specific JavaScript
        const assignedBusNumber = '<?= $busDetails['bus_number'] ?? '' ?>';
        let mapStudent, markerStudent;
        
        // Navigation
        function setupStudentNavigation() {
            const menuButtons = document.querySelectorAll('.sidebar nav button, .sidebar nav .nav-btn');
            
            menuButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    menuButtons.forEach(b => b.classList.remove('active'));
                    document.querySelectorAll('.content-body .section').forEach(sec => sec.classList.remove('active'));
                    
                    btn.classList.add('active');
                    const targetSection = document.getElementById(btn.dataset.target);
                    if (targetSection) {
                        targetSection.classList.add('active');
                        
                        // Initialize map when track section is opened
                        if (btn.dataset.target === 'track-section') {
                            setTimeout(initStudentMap, 100);
                        }
                    }
                });
            });
        }
        
        // Update route form
        document.getElementById('update-route-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            
            try {
                const response = await fetch('php_api/update_student_route.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Route updated successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to update route', 'error');
                }
            } catch (error) {
                console.error('Error updating route:', error);
                showToast('Error updating route', 'error');
            }
        });
        
        // Initialize map for student
        function initStudentMap() {
            const mapEl = document.getElementById('map-student');
            if (!mapEl || mapStudent) return;
            
            mapStudent = L.map(mapEl).setView([10.7905, 78.7047], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(mapStudent);
            
            updateStudentMapMarker();
            setInterval(updateStudentMapMarker, 15000);
        }
        
        // Update marker for student's bus
        async function updateStudentMapMarker() {
            if (!mapStudent || !assignedBusNumber) return;
            
            try {
                const response = await fetch('php_api/get_gps.php');
                const gpsData = await response.json();
                
                const busLocation = gpsData.find(item => item.bus_number === assignedBusNumber);
                
                if (busLocation) {
                    const lat = parseFloat(busLocation.lat);
                    const lng = parseFloat(busLocation.lng);
                    
                    if (!isNaN(lat) && !isNaN(lng)) {
                        const popupContent = `
                            <div style="text-align: center;">
                                <h4 style="margin: 0 0 8px 0;"><i class="fas fa-bus"></i> ${busLocation.bus_number}</h4>
                                <p style="margin: 4px 0;"><strong>Status:</strong> ${busLocation.status}</p>
                                <p style="margin: 4px 0;"><strong>Last Update:</strong><br>${busLocation.timestamp}</p>
                            </div>
                        `;
                        
                        if (markerStudent) {
                            markerStudent.setLatLng([lat, lng]).setPopupContent(popupContent);
                        } else {
                            const busIcon = L.divIcon({
                                html: '<i class="fas fa-bus" style="color: #3b82f6; font-size: 28px;"></i>',
                                className: 'bus-marker',
                                iconSize: [30, 30]
                            });
                            
                            markerStudent = L.marker([lat, lng], { icon: busIcon })
                                .addTo(mapStudent)
                                .bindPopup(popupContent)
                                .openPopup();
                            
                            mapStudent.setView([lat, lng], 14);
                        }
                    }
                }
            } catch (error) {
                console.error('Error fetching GPS data:', error);
            }
        }
        
        // Load notifications
        async function loadStudentNotifications() {
            const list = document.getElementById('notification-list-student');
            const badge = document.getElementById('notification-badge-student');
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
                
                if (badge) {
                    badge.textContent = notifications.length;
                    badge.style.display = 'inline-block';
                }
                
                notifications.forEach(note => {
                    const noteClass = note.message.includes('delay') || note.message.includes('cancelled') ? 'notification-warning' : '';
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
            setupStudentNavigation();
            loadStudentNotifications();
            
            // Auto-refresh notifications every 30 seconds
            setInterval(loadStudentNotifications, 30000);
        });
    </script>

    <!-- Suggestions Section -->
    <section id="suggestions-section" class="section">
        <h2><i class="fas fa-lightbulb"></i> Submit Suggestion</h2>
        
        <div class="card">
            <form id="suggestion-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="sug-category">Category *</label>
                        <select id="sug-category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <option value="Route">🗺️ Route</option>
                            <option value="Bus">🚌 Bus</option>
                            <option value="Driver">👨‍✈️ Driver</option>
                            <option value="General">💡 General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sug-priority">Priority *</label>
                        <select id="sug-priority" name="priority" required>
                            <option value="Normal">Normal</option>
                            <option value="High">High</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="sug-subject">Subject *</label>
                    <input type="text" id="sug-subject" name="subject" placeholder="Brief title of your suggestion" required>
                </div>
                <div class="form-group">
                    <label for="sug-suggestion">Your Suggestion *</label>
                    <textarea id="sug-suggestion" name="suggestion" rows="5" placeholder="Describe your suggestion in detail..." required></textarea>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Suggestion
                </button>
            </form>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>How it works:</strong>
            <p>Your suggestions will be sent directly to the Admin. They will review and respond to important suggestions. This helps improve the transport system for everyone!</p>
        </div>
    </section>
    <!-- Profile Section -->
    <section id="profile-section" class="section">
        <h2><i class="fas fa-user-circle"></i> My Profile</h2>
        <div class="card">
            <form id="student-profile-form" class="form-horizontal">
                <div class="form-row">
                    <div class="form-group">
                        <label for="student-username">Full Name *</label>
                        <input type="text" id="student-username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="student-phone">Phone Number *</label>
                        <input type="tel" id="student-phone" name="phone" pattern="[0-9]{10}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="student-current-password">Current Password (if changing)</label>
                        <input type="password" id="student-current-password" name="current_password">
                    </div>
                    <div class="form-group">
                        <label for="student-new-password">New Password</label>
                        <input type="password" id="student-new-password" name="new_password" minlength="6">
                    </div>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>
    </section>
    <script>
        // Suggestion Form
        document.getElementById('suggestion-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(e.target);
            const button = e.target.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;

            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

            try {
                const response = await fetch('php_api/submit_suggestion.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result?.success) {
                    showToast('Suggestion submitted successfully! Admin will review it.', 'success');
                    e.target.reset();
                } else {
                    showToast(result?.message || 'Failed to submit suggestion', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Failed to submit suggestion', 'error');
            } finally {
                button.disabled = false;
                button.innerHTML = originalText;
            }
        });

        // Load Profile
        async function loadStudentProfile() {
            try {
                const response = await fetch('php_api/get_profile.php');
                const result = await response.json();

                if (result?.success && result.profile) {
                    document.getElementById('student-username').value = result.profile.username;
                    document.getElementById('student-phone').value = result.profile.phone.replace('+91', '');
                }
            } catch (error) {
                console.error('Error loading profile:', error);
            }
        }

        // Update Profile Form
        document.getElementById('student-profile-form')?.addEventListener('submit', async (e) => {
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
                    document.getElementById('student-current-password').value = '';
                    document.getElementById('student-new-password').value = '';
                } else {
                    showToast(result?.message || 'Failed to update profile', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Failed to update profile', 'error');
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

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            loadStudentProfile();
        });
    </script>

</body>
</html>