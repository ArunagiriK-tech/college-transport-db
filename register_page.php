<?php
// register_page.php - Registration with Optional Phone Number
require_once 'config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = sanitize($_POST['role'] ?? '');
    $department = sanitize($_POST['department'] ?? '');
    $busNumber = sanitize($_POST['busNumber'] ?? '');
    $licenseNumber = sanitize($_POST['licenseNumber'] ?? '');
    $studentId = sanitize($_POST['studentId'] ?? '');
    $routeId = $_POST['routeId'] ?? '';

    if (empty($username) || empty($password) || empty($role)) {
        $error = "Username, password, and role are required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            // Check if username exists
            $existingUser = $usersCollection->findOne(['username' => $username]);
            
            if ($existingUser) {
                $error = "Username already exists!";
            } else {
                // If phone provided, validate and check uniqueness
                $formattedPhone = null;
                if (!empty($phone)) {
                    $formattedPhone = formatPhone($phone);
                    
                    if (!preg_match('/^\+[1-9]\d{1,14}$/', $formattedPhone)) {
                        $error = "Invalid phone number format. Use: 9876543210";
                    } else {
                        // Check if phone already exists
                        $existingPhone = $usersCollection->findOne(['phone' => $formattedPhone]);
                        if ($existingPhone) {
                            $error = "Phone number already registered!";
                        }
                    }
                }
                
                if (empty($error)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $userData = [
                        'username' => $username,
                        'password_hash' => $hashed_password,
                        'user_role' => $role,
                        'created_at' => new MongoDB\BSON\UTCDateTime(),
                        'status' => 'active'
                    ];
                    
                    // Add phone if provided
                    if ($formattedPhone) {
                        $userData['phone'] = $formattedPhone;
                    }

                    if ($role === 'Transport In-charge') {
                        if (empty($department)) {
                            $error = "Department is required for Transport In-charge.";
                        } else {
                            $userData['department'] = $department;
                            if (!empty($busNumber)) {
                                $userData['busNumber'] = strtoupper($busNumber);
                            }
                        }
                    } elseif ($role === 'Driver') {
                        if (empty($licenseNumber)) {
                            $error = "License number is required for Driver.";
                        } else {
                            $userData['licenseNumber'] = strtoupper($licenseNumber);
                        }
                    } elseif ($role === 'Student') {
                        if (empty($studentId)) {
                            $error = "Student ID is required for Students.";
                        } else {
                            $userData['studentId'] = $studentId;
                            if (!empty($routeId)) {
                                $userData['routeId'] = $routeId;
                            }
                        }
                    }

                    if (empty($error)) {
                        $result = $usersCollection->insertOne($userData);
                        
                        if ($result->getInsertedCount() > 0) {
                            $success = "✅ Registration successful! Login with username: <strong>{$username}</strong>";
                            $username = $phone = $department = $busNumber = $licenseNumber = $studentId = $routeId = '';
                            $role = '';
                        } else {
                            $error = "Registration failed. Please try again.";
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CTMS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .conditional-field { display: none; }
    </style>
</head>
<body class="login-body">
    <div class="login-wrapper">
        <div class="welcome-panel">
            <h1>Join the System</h1>
            <p>Create your account to get started.</p>
            <div class="welcome-info">
                <p>🔐 Secure Registration</p>
                <p>👤 Username-Based Login</p>
                <p>⚡ Quick Setup</p>
            </div>
        </div>
        <div class="form-panel">
            <div class="form-container">
                <form method="POST" action="register_page.php" id="registerForm">
                    <h2>Create Account</h2>
                    
                    <?php if ($error): ?>
                        <div class="error-message">
                            <span>⚠️</span> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="success-message"><?= $success ?> <a href="index.php">Login now</a></div>
                    <?php endif; ?>

                    <div class="input-group">
                        <label for="username">Username *</label>
                        <input 
                            id="username" 
                            type="text" 
                            name="username" 
                            placeholder="Choose a unique username"
                            value="<?= isset($username) ? htmlspecialchars($username) : '' ?>"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="password">Password *</label>
                        <input 
                            id="password" 
                            type="password" 
                            name="password" 
                            placeholder="Minimum 6 characters"
                            minlength="6"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="phone">Phone Number (Optional - for SMS alerts)</label>
                        <input 
                            id="phone" 
                            type="tel" 
                            name="phone" 
                            placeholder="9876543210"
                            pattern="[0-9]{10}"
                            value="<?= isset($phone) ? htmlspecialchars($phone) : '' ?>"
                        >
                        <small>Optional: Used for SMS notifications and forgot password</small>
                    </div>

                    <div class="input-group">
                        <label for="role">Select Role *</label>
                        <select id="role" name="role" required onchange="toggleRoleFields()">
                            <option value="">--Select Role--</option>
                            <option value="Admin">Admin</option>
                            <option value="Transport In-charge">Transport In-charge</option>
                            <option value="Driver">Driver</option>
                            <option value="Security">Security</option>
                            <option value="Student">Student</option>
                        </select>
                    </div>

                    <!-- Transport In-charge Fields -->
                    <div id="inchargeFields" class="conditional-field">
                        <div class="input-group">
                            <label for="department">Department *</label>
                            <input 
                                id="department" 
                                type="text" 
                                name="department" 
                                placeholder="e.g., North Wing"
                            >
                        </div>
                        <div class="input-group">
                            <label for="busNumber">Assigned Bus (Optional)</label>
                            <input 
                                id="busNumber" 
                                type="text" 
                                name="busNumber" 
                                placeholder="e.g., TN45AB1234"
                            >
                        </div>
                    </div>

                    <!-- Driver Fields -->
                    <div id="driverFields" class="conditional-field">
                        <div class="input-group">
                            <label for="licenseNumber">License Number *</label>
                            <input 
                                id="licenseNumber" 
                                type="text" 
                                name="licenseNumber" 
                                placeholder="e.g., TN01 20230045678"
                            >
                        </div>
                    </div>

                    <!-- Student Fields -->
                    <div id="studentFields" class="conditional-field">
                        <div class="input-group">
                            <label for="studentId">Student ID *</label>
                            <input 
                                id="studentId" 
                                type="text" 
                                name="studentId" 
                                placeholder="e.g., 2403730420521005"
                            >
                        </div>
                        <div class="input-group">
                            <label for="routeId">Preferred Route (Optional)</label>
                            <select id="routeId" name="routeId">
                                <option value="">-- Select Route --</option>
                                <?php
                                try {
                                    $routes = $routesCollection->find([], ['sort' => ['route_name' => 1]]);
                                    foreach ($routes as $route) {
                                        echo '<option value="' . $route['_id'] . '">' . htmlspecialchars($route['route_name']) . '</option>';
                                    }
                                } catch (Exception $e) {
                                    error_log("Error loading routes: " . $e->getMessage());
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Register</button>
                    <p class="register-link">Already have an account? <a href="index.php">Login here</a></p>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleRoleFields() {
            const role = document.getElementById('role').value;
            const inchargeFields = document.getElementById('inchargeFields');
            const driverFields = document.getElementById('driverFields');
            const studentFields = document.getElementById('studentFields');
            
            inchargeFields.style.display = 'none';
            driverFields.style.display = 'none';
            studentFields.style.display = 'none';
            
            document.getElementById('department').removeAttribute('required');
            document.getElementById('licenseNumber').removeAttribute('required');
            document.getElementById('studentId').removeAttribute('required');
            
            if (role === 'Transport In-charge') {
                inchargeFields.style.display = 'block';
                document.getElementById('department').setAttribute('required', 'required');
            } else if (role === 'Driver') {
                driverFields.style.display = 'block';
                document.getElementById('licenseNumber').setAttribute('required', 'required');
            } else if (role === 'Student') {
                studentFields.style.display = 'block';
                document.getElementById('studentId').setAttribute('required', 'required');
            }
        }
        
        window.onload = function() {
            toggleRoleFields();
        };
    </script>
</body>
</html>