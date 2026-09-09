/* ====== script.js — College Transport Management System ====== */
'use strict';

/* ---------- GENERIC HELPER FUNCTIONS ---------- */
const $ = s => document.querySelector(s);
const $$ = s => document.querySelectorAll(s);

// API fetch with better error handling
async function apiFetch(url, options = {}) {
    try {
        // Add base path for API calls
        const apiUrl = url.startsWith('php_api/') ? url : `php_api/${url}`;
        const response = await fetch(apiUrl, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        return data;
    } catch (e) {
        console.error(`[CTMS API Error] URL: ${url}`, e);
        showToast('Operation failed. Please try again.', 'error');
        return null;
    }
}

// Toast notification system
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

/* ---------- UI AND NAVIGATION ---------- */
function updateGreeting() {
    const greetingElement = $('#greeting-text');
    if (!greetingElement) return;
    
    const hour = new Date().getHours();
    let greeting = "Good Night";
    if (hour >= 5 && hour < 12) greeting = "Good Morning";
    else if (hour >= 12 && hour < 17) greeting = "Good Afternoon";
    else if (hour >= 17 && hour < 21) greeting = "Good Evening";
}

function setupNavigation() {
    const menuButtons = $$('.sidebar nav button, .sidebar nav .nav-btn');
    
    menuButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            menuButtons.forEach(b => b.classList.remove('active'));
            $$('.content-body .section').forEach(sec => sec.classList.remove('active'));
            
            btn.classList.add('active');
            
            const targetSection = $('#' + btn.dataset.target);
            if (targetSection) {
                targetSection.classList.add('active');
                
                if (btn.dataset.target === 'gps-section') {
                    setTimeout(initMap, 100);
                }
            }
        });
    });
}

/* ---------- GPS Map Functions ---------- */
let map, markers = {};

function initMap() {
    const mapEl = $('#map');
    if (!mapEl) return;
    
    if (!map) {
        map = L.map(mapEl).setView([10.7905, 78.7047], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 18
        }).addTo(map);
        
        updateMapMarkers();
        setInterval(updateMapMarkers, 15000);
    } else {
        setTimeout(() => map.invalidateSize(), 100);
        updateMapMarkers();
    }
}

async function updateMapMarkers() {
    if (!map) return;
    
    const gpsData = await apiFetch('get_gps.php');
    if (!gpsData || !Array.isArray(gpsData)) return;
    
    Object.keys(markers).forEach(busId => {
        if (!gpsData.some(item => item.bus_number === busId)) {
            map.removeLayer(markers[busId]);
            delete markers[busId];
        }
    });
    
    gpsData.forEach(item => {
        const id = item.bus_number;
        const lat = parseFloat(item.lat);
        const lng = parseFloat(item.lng);
        
        if (isNaN(lat) || isNaN(lng)) return;
        
        const popupContent = `
            <div style="text-align: center;">
                <h4 style="margin: 0 0 8px 0;"><i class="fas fa-bus"></i> ${id}</h4>
                <p style="margin: 4px 0;"><strong>Status:</strong> ${item.status || 'On Duty'}</p>
                <p style="margin: 4px 0;"><strong>Last Update:</strong><br>${item.timestamp}</p>
            </div>
        `;
        
        if (markers[id]) {
            markers[id].setLatLng([lat, lng]).setPopupContent(popupContent);
        } else {
            const busIcon = L.divIcon({
                html: '<i class="fas fa-bus" style="color: #3b82f6; font-size: 24px;"></i>',
                className: 'bus-marker',
                iconSize: [30, 30]
            });
            
            markers[id] = L.marker([lat, lng], { icon: busIcon })
                .addTo(map)
                .bindPopup(popupContent);
        }
    });
}

function refreshGPS() {
    if (map) {
        updateMapMarkers();
        showToast('GPS data refreshed', 'success');
    }
}

/* ---------- DATA LOADING FUNCTIONS ---------- */
async function loadBuses() {
    const tbody = $('#bus-table tbody');
    const select = $('#bus-select');
    const assignBusSelect = $('#assign-bus-select');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="6" class="loading">Loading buses...</td></tr>';
    
    const buses = await apiFetch('get_buses.php');
    tbody.innerHTML = '';
    
    if (select) select.innerHTML = '<option value="">-- Select Bus --</option>';
    if (assignBusSelect) assignBusSelect.innerHTML = '<option value="">-- Select Bus --</option>';
    
    if (!buses || buses.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="no-data">No buses found. Add your first bus!</td></tr>';
        updateDashboardStats('buses', 0);
        return;
    }
    
    buses.forEach(bus => {
        const serviceDate = new Date(bus.last_service_date);
        const today = new Date();
        const daysSince = Math.floor((today - serviceDate) / (1000 * 60 * 60 * 24));
        const serviceWarning = daysSince > 90 ? ' class="warning"' : '';
        
        tbody.innerHTML += `
            <tr>
                <td><strong>${bus.bus_number}</strong></td>
                <td>${bus.capacity}</td>
                <td><span class="status-badge status-${bus.status.toLowerCase().replace(' ', '-')}">${bus.status}</span></td>
                <td>${bus.last_service_date}</td>
                <td${serviceWarning}>${daysSince} days</td>
                <td>
                    <button class="btn-icon btn-edit" onclick="editBus('${bus._id}')" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon btn-delete" onclick="deleteBus('${bus._id}')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        
        if (select) {
            select.innerHTML += `<option value="${bus._id}">${bus.bus_number} (${bus.capacity} seats)</option>`;
        }
        if (assignBusSelect) {
            assignBusSelect.innerHTML += `<option value="${bus._id}">${bus.bus_number} (${bus.capacity} seats)</option>`;
        }
    });
    
    updateDashboardStats('buses', buses.length);
}

async function loadDrivers() {
    const tbody = $('#driver-table tbody');
    const select = $('#driver-select');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="4" class="loading">Loading drivers...</td></tr>';
    
    const drivers = await apiFetch('get_drivers.php');
    tbody.innerHTML = '';
    
    if (select) select.innerHTML = '<option value="">-- Select Driver --</option>';
    
    if (!drivers || drivers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="no-data">No drivers found. Add your first driver!</td></tr>';
        updateDashboardStats('drivers', 0);
        return;
    }
    
    drivers.forEach(driver => {
        tbody.innerHTML += `
            <tr>
                <td><strong>${driver.name}</strong></td>
                <td>${driver.license_details}</td>
                <td><span class="status-badge status-${driver.status.toLowerCase().replace(' ', '-')}">${driver.status}</span></td>
                <td>
                    <button class="btn-icon btn-edit" onclick="editDriver('${driver._id}')" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon btn-delete" onclick="deleteDriver('${driver._id}')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        
        if (select) {
            select.innerHTML += `<option value="${driver._id}">${driver.name}</option>`;
        }
    });
    
    updateDashboardStats('drivers', drivers.length);
}

async function loadRoutes() {
    const tbody = $('#route-table tbody');
    const select = $('#route-select');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="4" class="loading">Loading routes...</td></tr>';
    
    const routes = await apiFetch('get_routes.php');
    tbody.innerHTML = '';
    
    if (select) select.innerHTML = '<option value="">-- Select Route --</option>';
    
    if (!routes || routes.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="no-data">No routes found. Add your first route!</td></tr>';
        updateDashboardStats('routes', 0);
        return;
    }
    
    routes.forEach(route => {
        tbody.innerHTML += `
            <tr>
                <td><strong>${route.route_name}</strong></td>
                <td>${route.area_coverage}</td>
                <td><span class="badge">${route.student_count} students</span></td>
                <td>
                    <button class="btn-icon btn-edit" onclick="editRoute('${route._id}')" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon btn-delete" onclick="deleteRoute('${route._id}')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        
        if (select) {
            select.innerHTML += `<option value="${route._id}">${route.route_name} (${route.student_count} students)</option>`;
        }
    });
    
    updateDashboardStats('routes', routes.length);
}

async function loadAllocations() {
    const tbody = $('#allocation-table tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="6" class="loading">Loading allocations...</td></tr>';
    
    const allocations = await apiFetch('get_allocations.php');
    tbody.innerHTML = '';
    
    if (!allocations || allocations.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="no-data">No allocations found. Create your first allocation!</td></tr>';
        updateDashboardStats('allocations', 0);
        return;
    }
    
    allocations.forEach(alloc => {
        tbody.innerHTML += `
            <tr>
                <td><strong>${alloc.bus_number}</strong></td>
                <td>${alloc.driver_name}</td>
                <td>${alloc.route_name}</td>
                <td>${alloc.incharge_name || '<em>Not Assigned</em>'}</td>
                <td><span class="badge">${alloc.student_count || 0} students</span></td>
                <td>
                    <button class="btn-icon btn-edit" onclick="editAllocation('${alloc.allocation_id}')" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-icon btn-delete" onclick="deleteAllocation('${alloc.allocation_id}')" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    updateDashboardStats('allocations', allocations.length);
}

async function loadIncharges() {
    const tbody = $('#incharge-table tbody');
    const inchargeUserSelect = $('#incharge-user-select');
    const allocSelect = $('#incharge-select-alloc');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="4" class="loading">Loading in-charges...</td></tr>';
    
    const users = await apiFetch('get_users.php');
    
    // Get all transport in-charges
    const incharges = users ? users.filter(u => u.user_role === 'Transport In-charge') : [];
    
    tbody.innerHTML = '';
    
    if (incharges.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="no-data">No in-charges found.</td></tr>';
    } else {
        incharges.forEach(ic => {
            tbody.innerHTML += `
                <tr>
                    <td><strong>${ic.username}</strong></td>
                    <td>${ic.department || 'Not Set'}</td>
                    <td>${ic.busNumber || '<em>Not Assigned</em>'}</td>
                    <td>
                        <button class="btn-icon btn-delete" onclick="removeInchargeBus('${ic._id}')" title="Remove Bus Assignment">
                            <i class="fas fa-user-minus"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }

    // Populate in-charge select (only Transport In-charges)
    if (inchargeUserSelect) {
        inchargeUserSelect.innerHTML = '<option value="">-- Select In-charge --</option>';
        incharges.forEach(ic => {
            inchargeUserSelect.innerHTML += `<option value="${ic._id}">${ic.username} - ${ic.department || 'N/A'}</option>`;
        });
    }
    
    // Populate allocation in-charge select
    if (allocSelect) {
        allocSelect.innerHTML = '<option value="">-- Select In-charge --</option>';
        incharges.forEach(ic => {
            allocSelect.innerHTML += `<option value="${ic._id}">${ic.username}</option>`;
        });
    }
}

// Remove bus assignment from in-charge
async function removeInchargeBus(id) {
    if (!confirm('Remove bus assignment from this in-charge?')) return;
    
    const result = await apiFetch('remove_incharge_bus.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('Bus assignment removed successfully', 'success');
        loadIncharges();
    } else {
        showToast(result?.message || 'Failed to remove assignment', 'error');
    }
}

async function loadNotifications() {
    const list = $('#notification-list');
    const badge = $('#notification-badge');
    if (!list) return;
    
    list.innerHTML = '<li class="loading">Loading notifications...</li>';
    
    const notifications = await apiFetch('get_notifications.php');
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
        const noteClass = note.message.includes('overload') || note.message.includes('maintenance') ? 'notification-warning' : '';
        list.innerHTML += `
            <li class="notification-item ${noteClass}">
                <div class="notification-content">
                    <span class="notification-time">${note.timestamp}</span>
                    <p class="notification-message">${note.message}</p>
                </div>
                <button class="btn-icon" onclick="markNotificationRead('${note._id}')" title="Mark as read">
                    <i class="fas fa-times"></i>
                </button>
            </li>
        `;
    });
}

async function markNotificationRead(id) {
    const result = await apiFetch('mark_notification_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        loadNotifications();
        showToast('Notification dismissed', 'success');
    }
}

/* ---------- DASHBOARD STATS ---------- */
function updateDashboardStats(type, count) {
    const element = $(`#total-${type}`);
    if (element) {
        element.textContent = count;
        element.classList.add('stat-update');
        setTimeout(() => element.classList.remove('stat-update'), 300);
    }
}

/* ---------- FORM HANDLING ---------- */
function setupForms() {
    // Bus Form
    $('#add-bus-form')?.addEventListener('submit', async e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const result = await apiFetch('add_bus.php', { method: 'POST', body: formData });
        
        if (result?.success) {
            showToast('Bus added successfully!', 'success');
            e.target.reset();
            loadBuses();
        } else {
            showToast(result?.message || 'Failed to add bus', 'error');
        }
    });
    
    // Driver Form
    $('#add-driver-form')?.addEventListener('submit', async e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const result = await apiFetch('add_driver.php', { method: 'POST', body: formData });
        
        if (result?.success) {
            showToast('Driver added successfully!', 'success');
            e.target.reset();
            loadDrivers();
        } else {
            showToast(result?.message || 'Failed to add driver', 'error');
        }
    });
    
    // Route Form
    $('#add-route-form')?.addEventListener('submit', async e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const result = await apiFetch('add_route.php', { method: 'POST', body: formData });
        
        if (result?.success) {
            showToast('Route added successfully!', 'success');
            e.target.reset();
            loadRoutes();
        } else {
            showToast(result?.message || 'Failed to add route', 'error');
        }
    });
    
    // Allocation Form
    $('#add-allocation-form')?.addEventListener('submit', async e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const result = await apiFetch('add_allocation.php', { method: 'POST', body: formData });
        
        if (result?.success) {
            showToast('Allocation created successfully!', 'success');
            e.target.reset();
            loadAllocations();
            setTimeout(runCapacityCheck, 500);
        } else {
            showToast(result?.message || 'Failed to create allocation', 'error');
        }
    });
    
    // In-charge Form (Assign to Bus)
    $('#add-incharge-form')?.addEventListener('submit', async e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const result = await apiFetch('add_incharge.php', { method: 'POST', body: formData });
        
        if (result?.success) {
            showToast('In-charge assigned to bus successfully!', 'success');
            e.target.reset();
            loadIncharges();
        } else {
            showToast(result?.message || 'Failed to assign in-charge', 'error');
        }
    });
}

/* ---------- DELETE FUNCTIONS ---------- */
async function deleteBus(id) {
    if (!confirm('Are you sure you want to delete this bus?')) return;
    
    const result = await apiFetch('delete_bus.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('Bus deleted successfully', 'success');
        loadBuses();
    } else {
        showToast(result?.message || 'Failed to delete bus', 'error');
    }
}

async function deleteDriver(id) {
    if (!confirm('Are you sure you want to delete this driver?')) return;
    
    const result = await apiFetch('delete_driver.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('Driver deleted successfully', 'success');
        loadDrivers();
    } else {
        showToast(result?.message || 'Failed to delete driver', 'error');
    }
}

async function deleteRoute(id) {
    if (!confirm('Are you sure you want to delete this route?')) return;
    
    const result = await apiFetch('delete_route.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('Route deleted successfully', 'success');
        loadRoutes();
    } else {
        showToast(result?.message || 'Failed to delete route', 'error');
    }
}

async function deleteAllocation(id) {
    if (!confirm('Are you sure you want to delete this allocation?')) return;
    
    const result = await apiFetch('delete_allocation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('Allocation deleted successfully', 'success');
        loadAllocations();
    } else {
        showToast(result?.message || 'Failed to delete allocation', 'error');
    }
}

async function deleteIncharge(id) {
    if (!confirm('Are you sure you want to remove this in-charge?')) return;
    
    const result = await apiFetch('delete_incharge.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    
    if (result?.success) {
        showToast('In-charge removed successfully', 'success');
        loadIncharges();
    } else {
        showToast(result?.message || 'Failed to remove in-charge', 'error');
    }
}

/* ---------- EDIT FUNCTIONS ---------- */
let currentEditId = null;
let currentEditType = null;

async function editBus(id) {
    try {
        const response = await fetch(`php_api/get_buses.php`);
        const buses = await response.json();
        const bus = buses.find(b => b._id === id);
        
        if (!bus) {
            showToast('Bus not found', 'error');
            return;
        }
        
        currentEditId = id;
        currentEditType = 'bus';
        
        showEditModal('Edit Bus', `
            <form id="edit-bus-modal-form" class="form-horizontal">
                <div class="form-group">
                    <label for="edit-bus-number">Bus Number *</label>
                    <input type="text" id="edit-bus-number" name="bus_number" value="${bus.bus_number}" required>
                </div>
                <div class="form-group">
                    <label for="edit-capacity">Capacity *</label>
                    <input type="number" id="edit-capacity" name="capacity" value="${bus.capacity}" min="1" required>
                </div>
                <div class="form-group">
                    <label for="edit-bus-status">Status *</label>
                    <select id="edit-bus-status" name="status" required>
                        <option value="Available" ${bus.status === 'Available' ? 'selected' : ''}>Available</option>
                        <option value="On Duty" ${bus.status === 'On Duty' ? 'selected' : ''}>On Duty</option>
                        <option value="Under Maintenance" ${bus.status === 'Under Maintenance' ? 'selected' : ''}>Under Maintenance</option>
                        <option value="Breakdown" ${bus.status === 'Breakdown' ? 'selected' : ''}>Breakdown</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-service-date">Last Service Date *</label>
                    <input type="date" id="edit-service-date" name="last_service_date" value="${bus.last_service_date}" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Update Bus</button>
                </div>
            </form>
        `);
        
        document.getElementById('edit-bus-modal-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await submitEdit('update_bus.php', new FormData(e.target));
        });
        
    } catch (error) {
        console.error('Error loading bus for edit:', error);
        showToast('Error loading bus data', 'error');
    }
}

async function editDriver(id) {
    try {
        const response = await fetch(`php_api/get_drivers.php`);
        const drivers = await response.json();
        const driver = drivers.find(d => d._id === id);
        
        if (!driver) {
            showToast('Driver not found', 'error');
            return;
        }
        
        currentEditId = id;
        currentEditType = 'driver';
        
        showEditModal('Edit Driver', `
            <form id="edit-driver-modal-form" class="form-horizontal">
                <div class="form-group">
                    <label for="edit-driver-name">Driver Name *</label>
                    <input type="text" id="edit-driver-name" name="name" value="${driver.name}" required>
                </div>
                <div class="form-group">
                    <label for="edit-license">License Number *</label>
                    <input type="text" id="edit-license" name="license_details" value="${driver.license_details}" required>
                </div>
                <div class="form-group">
                    <label for="edit-driver-status">Status *</label>
                    <select id="edit-driver-status" name="status" required>
                        <option value="Available" ${driver.status === 'Available' ? 'selected' : ''}>Available</option>
                        <option value="On Duty" ${driver.status === 'On Duty' ? 'selected' : ''}>On Duty</option>
                        <option value="On Leave" ${driver.status === 'On Leave' ? 'selected' : ''}>On Leave</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Update Driver</button>
                </div>
            </form>
        `);
        
        document.getElementById('edit-driver-modal-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await submitEdit('update_driver.php', new FormData(e.target));
        });
        
    } catch (error) {
        console.error('Error loading driver for edit:', error);
        showToast('Error loading driver data', 'error');
    }
}

async function editRoute(id) {
    try {
        const response = await fetch(`php_api/get_routes.php`);
        const routes = await response.json();
        const route = routes.find(r => r._id === id);
        
        if (!route) {
            showToast('Route not found', 'error');
            return;
        }
        
        currentEditId = id;
        currentEditType = 'route';
        
        showEditModal('Edit Route', `
            <form id="edit-route-modal-form" class="form-horizontal">
                <div class="form-group">
                    <label for="edit-route-name">Route Name *</label>
                    <input type="text" id="edit-route-name" name="route_name" value="${route.route_name}" required>
                </div>
                <div class="form-group">
                    <label for="edit-student-count">Number of Students *</label>
                    <input type="number" id="edit-student-count" name="student_count" value="${route.student_count}" min="0" required>
                </div>
                <div class="form-group full-width">
                    <label for="edit-area-coverage">Area Coverage / Stops *</label>
                    <textarea id="edit-area-coverage" name="area_coverage" rows="4" required>${route.area_coverage}</textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Update Route</button>
                </div>
            </form>
        `);
        
        document.getElementById('edit-route-modal-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await submitEdit('update_route.php', new FormData(e.target));
        });
        
    } catch (error) {
        console.error('Error loading route for edit:', error);
        showToast('Error loading route data', 'error');
    }
}

async function editAllocation(id) {
    try {
        const [allocations, buses, drivers, routes, users] = await Promise.all([
            fetch('php_api/get_allocations.php').then(r => r.json()),
            fetch('php_api/get_buses.php').then(r => r.json()),
            fetch('php_api/get_drivers.php').then(r => r.json()),
            fetch('php_api/get_routes.php').then(r => r.json()),
            fetch('php_api/get_users.php').then(r => r.json())
        ]);
        
        const allocation = allocations.find(a => a.allocation_id === id);
        
        if (!allocation) {
            showToast('Allocation not found', 'error');
            return;
        }
        
        currentEditId = id;
        currentEditType = 'allocation';
        
        const currentBus = buses.find(b => b.bus_number === allocation.bus_number);
        const currentDriver = drivers.find(d => d.name === allocation.driver_name);
        const currentRoute = routes.find(r => r.route_name === allocation.route_name);
        const incharges = users.filter(u => u.user_role === 'Transport In-charge');
        
        showEditModal('Edit Allocation', `
            <form id="edit-allocation-modal-form" class="form-horizontal">
                <div class="form-group">
                    <label for="edit-alloc-bus">Select Bus *</label>
                    <select id="edit-alloc-bus" name="bus_id" required>
                        ${buses.map(bus => `
                            <option value="${bus._id}" ${currentBus && bus._id === currentBus._id ? 'selected' : ''}>
                                ${bus.bus_number} (${bus.capacity} seats)
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-alloc-driver">Select Driver *</label>
                    <select id="edit-alloc-driver" name="driver_id" required>
                        ${drivers.map(driver => `
                            <option value="${driver._id}" ${currentDriver && driver._id === currentDriver._id ? 'selected' : ''}>
                                ${driver.name}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-alloc-route">Select Route *</label>
                    <select id="edit-alloc-route" name="route_id" required>
                        ${routes.map(route => `
                            <option value="${route._id}" ${currentRoute && route._id === currentRoute._id ? 'selected' : ''}>
                                ${route.route_name} (${route.student_count} students)
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-alloc-incharge">Assign In-charge *</label>
                    <select id="edit-alloc-incharge" name="incharge_id" required>
                        <option value="">-- Select In-charge --</option>
                        ${incharges.map(ic => `
                            <option value="${ic._id}" ${allocation.incharge_name === ic.username ? 'selected' : ''}>
                                ${ic.username}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Update Allocation</button>
                </div>
            </form>
        `);
        
        document.getElementById('edit-allocation-modal-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await submitEdit('update_allocation.php', new FormData(e.target));
        });
        
    } catch (error) {
        console.error('Error loading allocation for edit:', error);
        showToast('Error loading allocation data', 'error');
    }
}

async function submitEdit(endpoint, formData) {
    formData.append('id', currentEditId);
    
    try {
        const result = await apiFetch(endpoint, {
            method: 'POST',
            body: formData
        });
        
        if (result?.success) {
            showToast(result.message || 'Updated successfully!', 'success');
            closeEditModal();
            
            if (currentEditType === 'bus') loadBuses();
            else if (currentEditType === 'driver') loadDrivers();
            else if (currentEditType === 'route') loadRoutes();
            else if (currentEditType === 'allocation') loadAllocations();
        } else {
            showToast(result?.message || 'Failed to update', 'error');
        }
    } catch (error) {
        console.error('Error submitting edit:', error);
        showToast('Error updating data', 'error');
    }
}

function showEditModal(title, content) {
    const existingModal = document.getElementById('edit-modal');
    if (existingModal) {
        existingModal.remove();
    }
    
    const modal = document.createElement('div');
    modal.id = 'edit-modal';
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>${title}</h3>
                <button class="modal-close" onclick="closeEditModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                ${content}
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeEditModal();
        }
    });
    
    document.addEventListener('keydown', handleEscapeKey);
}

function closeEditModal() {
    const modal = document.getElementById('edit-modal');
    if (modal) {
        modal.remove();
    }
    document.body.style.overflow = '';
    document.removeEventListener('keydown', handleEscapeKey);
    currentEditId = null;
    currentEditType = null;
}

function handleEscapeKey(e) {
    if (e.key === 'Escape') {
        closeEditModal();
    }
}

/* ---------- SMS FUNCTIONS ---------- */

// Character counter for SMS
document.addEventListener('DOMContentLoaded', () => {
    const smsMessage = $('#sms-message');
    const bulkMessage = $('#bulk-message');
    
    if (smsMessage) {
        smsMessage.addEventListener('input', (e) => {
            const charCount = $('#char-count');
            if (charCount) {
                charCount.textContent = e.target.value.length;
            }
        });
    }
    
    if (bulkMessage) {
        bulkMessage.addEventListener('input', (e) => {
            const bulkCharCount = $('#bulk-char-count');
            if (bulkCharCount) {
                bulkCharCount.textContent = e.target.value.length;
            }
        });
    }
});

// Send Single SMS
function setupSMSForms() {
    $('#send-sms-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const button = e.target.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;
        
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        
        try {
            const result = await apiFetch('send_sms.php', {
                method: 'POST',
                body: formData
            });
            
            if (result?.success) {
                showToast(result.message, 'success');
                e.target.reset();
                const charCount = $('#char-count');
                if (charCount) charCount.textContent = '0';
            } else {
                showToast(result?.message || 'Failed to send SMS', 'error');
            }
        } catch (error) {
            console.error('Error sending SMS:', error);
            showToast('Error sending SMS', 'error');
        } finally {
            button.disabled = false;
            button.innerHTML = originalText;
        }
    });

    // Send Bulk SMS
    $('#send-bulk-sms-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const recipients = formData.get('recipients').split(',').length;
        
        if (!confirm(`Send SMS to ${recipients} recipients?`)) {
            return;
        }
        
        const button = e.target.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;
        
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending Bulk SMS...';
        
        try {
            const result = await apiFetch('send_bulk_sms.php', {
                method: 'POST',
                body: formData
            });
            
            if (result?.success) {
                showToast(result.message, 'success');
                if (result.failed && result.failed.length > 0) {
                    console.warn('Failed numbers:', result.failed);
                }
                e.target.reset();
                const bulkCharCount = $('#bulk-char-count');
                if (bulkCharCount) bulkCharCount.textContent = '0';
            } else {
                showToast(result?.message || 'Failed to send bulk SMS', 'error');
            }
        } catch (error) {
            console.error('Error sending bulk SMS:', error);
            showToast('Error sending bulk SMS', 'error');
        } finally {
            button.disabled = false;
            button.innerHTML = originalText;
        }
    });
}

// Send Maintenance Reminders
async function sendMaintenanceReminders() {
    if (!confirm('Send maintenance reminder SMS to all relevant contacts?')) return;
    
    showToast('Sending maintenance reminders...', 'info');
    
    try {
        await apiFetch('check_maintenance.php');
        
        const buses = await apiFetch('get_buses.php');
        const overdueDate = new Date();
        overdueDate.setDate(overdueDate.getDate() - 90);
        
        const overdueBuses = buses.filter(bus => {
            const serviceDate = new Date(bus.last_service_date);
            return serviceDate < overdueDate;
        });
        
        if (overdueBuses.length === 0) {
            showToast('No buses need maintenance reminders', 'info');
            return;
        }
        
        let message = `MAINTENANCE REMINDER: ${overdueBuses.length} bus(es) need service: `;
        overdueBuses.forEach((bus, index) => {
            message += bus.bus_number;
            if (index < overdueBuses.length - 1) message += ', ';
        });
        
        const result = await apiFetch('send_sms.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `to=${encodeURIComponent('+919876543210')}&message=${encodeURIComponent(message)}&type=maintenance`
        });
        
        if (result?.success) {
            showToast('Maintenance reminders sent successfully', 'success');
        } else {
            showToast('Failed to send maintenance reminders', 'error');
        }
    } catch (error) {
        console.error('Error sending maintenance reminders:', error);
        showToast('Error sending reminders', 'error');
    }
}

// Send Capacity Alerts
async function sendCapacityAlerts() {
    if (!confirm('Send capacity alert SMS for overloaded buses?')) return;
    
    showToast('Checking capacity and sending alerts...', 'info');
    
    try {
        const result = await apiFetch('check_capacity.php');
        
        if (result?.count > 0) {
            showToast(`Capacity alerts sent for ${result.count} overloaded bus(es)`, 'success');
        } else {
            showToast('No capacity issues found', 'info');
        }
    } catch (error) {
        console.error('Error sending capacity alerts:', error);
        showToast('Error sending alerts', 'error');
    }
}

// Send Daily Report
async function sendDailyReport() {
    if (!confirm('Send daily transport report SMS to admin?')) return;
    
    showToast('Generating and sending daily report...', 'info');
    
    try {
        const [buses, allocations, notifications] = await Promise.all([
            apiFetch('get_buses.php'),
            apiFetch('get_allocations.php'),
            apiFetch('get_notifications.php')
        ]);
        
        const message = `DAILY TRANSPORT REPORT (${new Date().toLocaleDateString()}): ` +
                       `Total Buses: ${buses.length}, ` +
                       `Active Allocations: ${allocations.length}, ` +
                       `Pending Alerts: ${notifications.length}. ` +
                       `Status: All systems operational.`;
        
        const result = await apiFetch('send_sms.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `to=${encodeURIComponent('+919876543210')}&message=${encodeURIComponent(message)}&type=general`
        });
        
        if (result?.success) {
            showToast('Daily report sent successfully', 'success');
        } else {
            showToast('Failed to send daily report', 'error');
        }
    } catch (error) {
        console.error('Error sending daily report:', error);
        showToast('Error sending report', 'error');
    }
}

// View SMS Log
function viewSMSLog() {
    showToast('SMS log viewer coming soon!', 'info');
}

/* ---------- MESSAGES SYSTEM ---------- */
async function loadMessages() {
    const inbox = $('#messages-inbox');
    if (!inbox) return;
    
    inbox.innerHTML = '<p class="loading">Loading...</p>';
    
    const messages = await apiFetch('get_messages.php?type=inbox');
    inbox.innerHTML = '';
    
    if (!messages || messages.length === 0) {
        inbox.innerHTML = '<p class="no-data">No messages</p>';
        return;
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
                ${!msg.read ? `<button onclick="markMessageRead('${msg._id}')" class="btn-icon">Mark as Read</button>` : ''}
            </div>
        `;
    });
}

async function markMessageRead(id) {
    await apiFetch('mark_message_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}`
    });
    loadMessages();
}

// Send message form
$('#send-message-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const result = await apiFetch('send_message.php', {
        method: 'POST',
        body: new FormData(e.target)
    });
    
    if (result?.success) {
        showToast(result.message, 'success');
        e.target.reset();
    } else {
        showToast(result?.message || 'Failed to send message', 'error');
    }
});

/* ---------- USER MANAGEMENT ---------- */
async function loadManageableUsers() {
    const tbody = $('#users-table tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="5" class="loading">Loading...</td></tr>';
    
    const users = await apiFetch('get_manageable_users.php');
    tbody.innerHTML = '';
    
    if (!users || users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="no-data">No users found</td></tr>';
        return;
    }
    
    users.forEach(user => {
        tbody.innerHTML += `
            <tr>
                <td><strong>${user.username}</strong></td>
                <td>${user.phone}</td>
                <td>${user.user_role}</td>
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
}

async function deleteUser(id, name) {
    if (!confirm(`Delete user: ${name}?`)) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('user_id', id);
    
    const result = await apiFetch('manage_users.php', {
        method: 'POST',
        body: formData
    });
    
    if (result?.success) {
        showToast('User deleted', 'success');
        loadManageableUsers();
    } else {
        showToast(result?.message || 'Failed to delete', 'error');
    }
}

async function changeUserPassword(id, name) {
    const newPassword = prompt(`Enter new password for ${name} (min 6 characters):`);
    if (!newPassword || newPassword.length < 6) {
        showToast('Password must be at least 6 characters', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'change_password');
    formData.append('user_id', id);
    formData.append('new_password', newPassword);
    
    const result = await apiFetch('manage_users.php', {
        method: 'POST',
        body: formData
    });
    
    if (result?.success) {
        showToast('Password changed and SMS sent', 'success');
    } else {
        showToast(result?.message || 'Failed to change password', 'error');
    }
}

// Add user form
$('#add-user-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'add');
    
    const result = await apiFetch('manage_users.php', {
        method: 'POST',
        body: formData
    });
    
    if (result?.success) {
        showToast('User added successfully', 'success');
        e.target.reset();
        loadManageableUsers();
    } else {
        showToast(result?.message || 'Failed to add user', 'error');
    }
});

/* ---------- ALERTS ---------- */
async function loadAlerts() {
    const container = $('#alerts-list');
    if (!container) return;
    
    container.innerHTML = '<p class="loading">Loading...</p>';
    
    const alerts = await apiFetch('get_alerts.php');
    container.innerHTML = '';
    
    if (!alerts || alerts.length === 0) {
        container.innerHTML = '<p class="no-data">No alerts</p>';
        return;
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
            </div>
        `;
    });
}

/* ---------- SUGGESTIONS ---------- */
async function loadSuggestions() {
    const tbody = $('#suggestions-table tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading...</td></tr>';
    
    const suggestions = await apiFetch('get_suggestions.php');
    tbody.innerHTML = '';
    
    if (!suggestions || suggestions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="no-data">No suggestions</td></tr>';
        return;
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
                    <button class="btn-icon" onclick="updateSuggestionStatus('${sug._id}')" title="Update Status">
                        <i class="fas fa-edit"></i>
                    </button>
                </td>
            </tr>
        `;
    });
}

/* ---------- REPORTS ---------- */
async function loadAllReports() {
    const container = $('#reports-list');
    if (!container) return;
    
    container.innerHTML = '<p class="loading">Loading...</p>';
    
    const reports = await apiFetch('get_all_reports.php');
    container.innerHTML = '';
    
    if (!reports || reports.length === 0) {
        container.innerHTML = '<p class="no-data">No reports available</p>';
        return;
    }
    
    reports.forEach(report => {
        container.innerHTML += `
            <div class="report-card">
                <div class="report-header">
                    <h4>${report.type}</h4>
                    <span>${report.date}</span>
                </div>
                <div class="report-body">
                    <p><strong>Submitted by:</strong> ${report.submitted_by}</p>
                    ${report.bus_number ? `<p><strong>Bus:</strong> ${report.bus_number}</p>` : ''}
                    ${report.km_traveled ? `<p><strong>KM Traveled:</strong> ${report.km_traveled} km</p>` : ''}
                    ${report.attendance ? `<p><strong>Attendance:</strong> ${report.attendance}%</p>` : ''}
                    ${report.buses_in_campus ? `<p><strong>Buses in Campus:</strong> ${report.buses_in_campus}</p>` : ''}
                </div>
            </div>
        `;
    });
}

/* ---------- PROFILE ---------- */
async function loadProfile() {
    const form = $('#profile-form');
    if (!form) return;
    const result = await apiFetch('get_profile.php');

if (result?.success && result.profile) {
    $('#profile-username').value = result.profile.username;
    $('#profile-phone').value = result.profile.phone.replace('+91', '');
}
}
$('#profile-form')?.addEventListener('submit', async (e) => {
e.preventDefault();
const result = await apiFetch('update_profile.php', {
    method: 'POST',
    body: new FormData(e.target)
});

if (result?.success) {
    showToast('Profile updated successfully', 'success');
    $('#current-password').value = '';
    $('#new-password-profile').value = '';
} else {
    showToast(result?.message || 'Failed to update profile', 'error');
}
});
/* ---------- HELPER FUNCTIONS ---------- */
function updateRecipientOptions() {
const type = $('#recipient-type').value;
const roleGroup = $('#role-group');
const userGroup = $('#user-group');
roleGroup.style.display = 'none';
userGroup.style.display = 'none';

if (type === 'role') {
    roleGroup.style.display = 'block';
} else if (type === 'specific') {
    userGroup.style.display = 'block';
    loadAllUsersForSelect();
}
}
async function loadAllUsersForSelect() {
const select = $('#recipient-user');
if (!select) return;
const users = await apiFetch('get_users.php');
select.innerHTML = '<option value="">-- Select User --</option>';

if (users) {
    users.forEach(user => {
        select.innerHTML += `<option value="${user._id}">${user.username} (${user.user_role})</option>`;
    });
}
}
// Initialize profile on load
document.addEventListener('DOMContentLoaded', () => {
loadProfile();
loadMessages();
loadManageableUsers();
loadAlerts();
loadSuggestions();
loadAllReports();
});

/* ---------- UTILITY FUNCTIONS ---------- */
async function runCapacityCheck() {
    showToast('Running capacity check...', 'info');
    const result = await apiFetch('check_capacity.php');
    if (result) {
        loadNotifications();
        showToast('Capacity check completed', 'success');
    }
}

async function runMaintenanceCheck() {
    showToast('Running maintenance check...', 'info');
    const result = await apiFetch('check_maintenance.php');
    if (result) {
        loadNotifications();
        showToast('Maintenance check completed', 'success');
    }
}

function refreshData() {
    showToast('Refreshing all data...', 'info');
    loadBuses();
    loadDrivers();
    loadRoutes();
    loadAllocations();
    loadIncharges();
    loadNotifications();
    if (map) updateMapMarkers();
}

/* ---------- NOTIFICATION AUTO-REFRESH ---------- */
function startNotificationRefresh() {
    setInterval(() => {
        const notifSection = $('#notification-section');
        if (notifSection && notifSection.classList.contains('active')) {
            loadNotifications();
        }
    }, 30000);
}

/* ---------- INITIALIZATION ---------- */
document.addEventListener('DOMContentLoaded', () => {
    console.log('CTMS System initialized');
    
    updateGreeting();
    setupNavigation();
    setupForms();
    setupSMSForms();
    
    // Load all data
    loadBuses();
    loadDrivers();
    loadRoutes();
    loadAllocations();
    loadIncharges();
    loadNotifications();
    
    // Start auto-refresh for notifications
    startNotificationRefresh();
    
    // Initialize map when GPS section is active
    const gpsSection = $('#gps-section');
    if (gpsSection && gpsSection.classList.contains('active')) {
        initMap();
    }
});