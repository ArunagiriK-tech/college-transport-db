<?php
// index.php - Login with Username + Forgot Password
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'Admin') header("Location: admin_page.php");
    elseif ($role === 'Transport In-charge') header("Location: incharge_page.php");
    elseif ($role === 'Driver') header("Location: driver_page.php");
    elseif ($role === 'Security') header("Location: security_page.php");
    elseif ($role === 'Student') header("Location: student_page.php");
    else header("Location: admin_page.php");
    exit;
}

// Handle Login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $login_error = 'Please enter both username and password.';
    } else {
        try {
            $user = $usersCollection->findOne(['username' => $username]);

            if ($user && isset($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = (string)$user['_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['phone'] = $user['phone'] ?? null;
                $_SESSION['role'] = $user['user_role'];
                
                if ($user['user_role'] === 'Transport In-charge' && isset($user['busNumber'])) {
                    $_SESSION['assigned_bus'] = $user['busNumber'];
                }
                
                if ($user['user_role'] === 'Admin') header("Location: admin_page.php");
                elseif ($user['user_role'] === 'Transport In-charge') header("Location: incharge_page.php");
                elseif ($user['user_role'] === 'Driver') header("Location: driver_page.php");
                elseif ($user['user_role'] === 'Security') header("Location: security_page.php");
                elseif ($user['user_role'] === 'Student') header("Location: student_page.php");
                else header("Location: admin_page.php");
                exit;
            } else {
                $login_error = 'Incorrect username or password!';
            }
        } catch (Exception $e) {
            $login_error = 'Login error. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Handle Forgot Password
$forgot_message = '';
$forgot_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
    $username = sanitize($_POST['forgot_username'] ?? '');
    
    if (empty($username)) {
        $forgot_error = 'Please enter your username.';
    } else {
        try {
            $user = $usersCollection->findOne(['username' => $username]);
            
            if ($user) {
                // Generate new temporary password
                $tempPassword = bin2hex(random_bytes(4)); // 8 character password
                $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);
                
                // Update password
                $usersCollection->updateOne(
                    ['_id' => $user['_id']],
                    ['$set' => ['password_hash' => $hashedPassword, 'temp_password' => true]]
                );
                
                // If user has phone, send SMS
                if (isset($user['phone']) && !empty($user['phone'])) {
                    $message = "CTMS Password Reset: Your new password is: {$tempPassword}. Please login and change it immediately.";
                    
                    try {
                        require_once 'php_api/sms_config.php';
                        
                        if (!SMS_TEST_MODE) {
                            require_once 'vendor/autoload.php';
                            $client = new \Twilio\Rest\Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
                            $client->messages->create(
                                $user['phone'],
                                ['from' => TWILIO_PHONE_NUMBER, 'body' => $message]
                            );
                        }
                        
                        logSMS($user['phone'], $message, SMS_TEST_MODE ? 'TEST_MODE' : 'SENT', 'PWD_RESET_' . uniqid());
                        $forgot_message = "Password reset successful! New password sent to your registered phone number.";
                    } catch (Exception $smsError) {
                        error_log("SMS Error: " . $smsError->getMessage());
                        $forgot_message = "Password reset successful! Your new password is: <strong>{$tempPassword}</strong> (Phone not registered, couldn't send SMS)";
                    }
                } else {
                    // No phone number, show password on screen
                    $forgot_message = "Password reset successful! Your new password is: <strong>{$tempPassword}</strong><br><small>Please add your phone number in profile to receive SMS alerts.</small>";
                }
            } else {
                $forgot_error = 'Username not found!';
            }
        } catch (Exception $e) {
            $forgot_error = 'Error processing request.';
            error_log("Forgot password error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CTMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-wrapper">
        <div class="welcome-panel">
            <h1>Welcome Back!</h1>
            <p>College Transport Management System</p>
            <div class="welcome-info">
                <p>🚌 Manage Buses</p>
                <p>👨‍✈️ Track Drivers</p>
                <p>🗺️ Monitor Routes</p>
                <p>📍 GPS Tracking</p>
            </div>
        </div>
        <div class="form-panel">
            <div class="form-container">
                <!-- Login Form -->
                <form action="index.php" method="POST" autocomplete="on" id="loginForm">
                    <h2>Login</h2>
                    <?php if(!empty($login_error)): ?>
                        <div class="error-message">
                            <span>⚠️</span> <?= htmlspecialchars($login_error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($forgot_message)): ?>
                        <div class="success-message"><?= $forgot_message ?></div>
                    <?php endif; ?>
                    
                    <div class="input-group">
                        <label for="username">Username</label>
                        <input 
                            id="username" 
                            type="text" 
                            name="username" 
                            placeholder="Enter your username"
                            autocomplete="username"
                            required
                        >
                    </div>
                    <div class="input-group">
                        <label for="password">Password</label>
                        <input 
                            id="password" 
                            type="password" 
                            name="password" 
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </div>
                    <button type="submit" name="login" class="btn-primary">Login</button>
                    <p class="register-link">
                        <a href="#" onclick="showForgotPassword(); return false;">Forgot Password?</a>
                    </p>
                    <p class="register-link">Don't have an account? <a href="register_page.php">Register here</a></p>
                </form>
                
                <!-- Forgot Password Form (Hidden) -->
                <form action="index.php" method="POST" id="forgotForm" style="display: none;">
                    <h2>Forgot Password</h2>
                    <?php if(!empty($forgot_error)): ?>
                        <div class="error-message">
                            <span>⚠️</span> <?= htmlspecialchars($forgot_error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="input-group">
                        <label for="forgot_username">Username</label>
                        <input 
                            id="forgot_username" 
                            type="text" 
                            name="forgot_username" 
                            placeholder="Enter your username"
                            required
                        >
                    </div>
                    <p class="alert alert-info">
                        <small>A new password will be sent to your registered phone number via SMS. If no phone is registered, it will be displayed here.</small>
                    </p>
                    <button type="submit" name="forgot_password" class="btn-primary">Reset Password</button>
                    <p class="register-link">
                        <a href="#" onclick="showLogin(); return false;">Back to Login</a>
                    </p>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function showForgotPassword() {
            document.getElementById('loginForm').style.display = 'none';
            document.getElementById('forgotForm').style.display = 'block';
        }
        
        function showLogin() {
            document.getElementById('loginForm').style.display = 'block';
            document.getElementById('forgotForm').style.display = 'none';
        }
        
        <?php if (!empty($forgot_error) || (!empty($forgot_message) && isset($_POST['forgot_password']))): ?>
        showForgotPassword();
        <?php endif; ?>
    </script>
</body>
</html>