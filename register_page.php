<?php
// register_page.php - Registration with Optional Phone Number
require_once 'config.php';

$success = '';
$error = '';
$username = '';
$phone = '';
$role = '';
$department = '';
$busNumber = '';
$licenseNumber = '';
$studentId = '';
$routeId = '';

// Safely preload routes before HTML starts so HTML never breaks mid-render
$availableRoutes = [];
try {
    if (isset($routesCollection)) {
        $cursor = $routesCollection->find([], ['sort' => ['route_name' => 1]]);
        foreach ($cursor as $r) {
            $availableRoutes[] = [
                'id' => (string)($r['_id'] ?? ''),
                'name' => (string)($r['route_name'] ?? 'Unnamed Route')
            ];
        }
    }
} catch (Throwable $e) {
    error_log("Error loading routes: " . $e->getMessage());
}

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
            $existingUser = $usersCollection->findOne(['username' => $username]);
            
            if ($existingUser) {
                $error = "Username already exists!";
            } else {
                $formattedPhone = null;
                if (!empty($phone)) {
                    $formattedPhone = formatPhone($phone);
                    
                    if (!preg_match('/^\+[1-9]\d{1,14}$/', $formattedPhone)) {
                        $error = "Invalid phone number format. Use: 9876543210";
                    } else {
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
                            $success = "✅ Registration successful! Login with username: <strong>" . htmlspecialchars($username) . "</strong>";
                            $username = $phone = $department = $busNumber = $licenseNumber = $studentId = $routeId = '';
                            $role = '';
                        } else {
                            $error = "Registration failed. Please try again.";
                        }
                    }
                }
            }
        } catch (Throwable $e) {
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
    <link rel="stylesheet" href="style.css?v=2">
    <style>
        * { box-sizing: border-box; }
        body.login-body {
            min-height: 100vh;
            height: auto !important;
            overflow-y: auto !important;
            padding: 2rem 1rem !important;
        }
        .login-wrapper {
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
        }
        .welcome-panel {
            border-radius: 1rem 0 0 1rem;
        }
        .form-panel {
            display: block !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            padding: 2rem !important;
        }
        .form-container {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        .conditional-field { display: none; }
        .submit-register-btn {
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            width: 100%;
            padding: 0.9rem 1rem;
            margin-top: 1.25rem;
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 0.5rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        .submit-register-btn:hover {
            background-color: #1d4ed8;
        }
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
                            value="<?= htmlspecialchars($username) ?>"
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
                            value="<?= htmlspecialchars($phone) ?>"
                        >
                        <small>Optional: Used for SMS notifications and forgot password</small>
                    </div>

                    <div class="input-group">
                        <label for="role">Select Role *</label>
                        <select id="role" name="role" required onchange="toggleRoleFields()">
                            <option value="">--Select Role--</option>
                            <option value="Admin" <?= $role === 'Admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="Transport In-charge" <?= $role === 'Transport In-charge' ? 'selected' : '' ?>>Transport In-charge</option>
                            <option value="Driver" <?= $role === 'Driver' ? 'selected' : '' ?>>Driver</option>
                            <option value="Security" <?= $role === 'Security' ? 'selected' : '' ?>>Security</option>
                            <option value="Student" <?= $role === 'Student' ? 'selected' : '' ?>>Student</option>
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
                                value="<?= htmlspecialchars($department) ?>"
                            >
                        </div>
                        <div class="input-group">
                            <label for="busNumber">Assigned Bus (Optional)</label>
                            <input 
                                id="busNumber" 
                                type="text" 
                                name="busNumber" 
                                placeholder="e.g., TN45AB1234"
                                value="<?= htmlspecialchars($busNumber) ?>"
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
                                value="<?= htmlspecialchars($licenseNumber) ?>"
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
                                value="<?= htmlspecialchars($studentId) ?>"
                            >
                        </div>
                        <div class="input-group">
                            <label for="routeId">Preferred Route (Optional)</label>
                            <select id="routeId" name="routeId">
                                <option value="">-- Select Route --</option>
                                <?php foreach ($availableRoutes as $r): ?>
                                    <option value="<?= htmlspecialchars($r['id']) ?>" <?= $routeId === $r['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="submit-register-btn">Register Account</button>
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