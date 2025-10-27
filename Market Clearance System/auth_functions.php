<?php
require_once 'config.php';

/**
 * Authenticate user with email and password
 */
function authenticateUser($email, $password, $remember_me = false) {
    $conn = getDBConnection();
    
    // Get user from database
    $stmt = $conn->prepare("SELECT user_id, email, password_hash, full_name, user_type, status, email_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Check if user exists
    if ($result->num_rows === 0) {
        logLoginAttempt($email, false, 'user_not_found');
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Check account status
    if ($user['status'] !== 'active') {
        logLoginAttempt($email, false, 'account_inactive');
        $conn->close();
        return ['success' => false, 'message' => 'Your account is not active. Please contact administrator.'];
    }
    
    // Verify password - THIS IS THE CRITICAL CHECK
    if (!password_verify($password, $user['password_hash'])) {
        logLoginAttempt($email, false, 'invalid_password');
        $conn->close();
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    // Check email verification
    if (!$user['email_verified']) {
        logLoginAttempt($email, false, 'email_not_verified');
        $conn->close();
        return ['success' => false, 'message' => 'Please verify your email address before logging in.'];
    }
    
    // Log successful login
    logLoginAttempt($email, true, null);
    
    // Update last login time and reset failed attempts
    $stmt = $conn->prepare("UPDATE users SET last_login = NOW(), failed_login_attempts = 0, account_locked_until = NULL WHERE user_id = ?");
    $stmt->bind_param("i", $user['user_id']);
    $stmt->execute();
    $stmt->close();
    
    // Create session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['last_activity'] = time();
    
    // Create remember me token if requested
    if ($remember_me) {
        createRememberMeToken($user['user_id']);
    }
    
    $conn->close();
    return ['success' => true, 'message' => 'Login successful', 'user_type' => $user['user_type']];
}

/**
 * Create remember me token
 */
function createRememberMeToken($user_id) {
    $conn = getDBConnection();
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $stmt = $conn->prepare("INSERT INTO login_sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $token, $ip_address, $user_agent, $expires_at);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    
    // Set cookie for 30 days
    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', isset($_SERVER['HTTPS']), true);
}

/**
 * Check if account is locked due to too many failed attempts
 */
function isAccountLocked($email) {
    $conn = getDBConnection();
    $lockout_time = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    
    $stmt = $conn->prepare("SELECT COUNT(*) as attempt_count FROM login_attempts WHERE email = ? AND success = 0 AND attempted_at > ?");
    $stmt->bind_param("ss", $email, $lockout_time);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    return $row['attempt_count'] >= MAX_LOGIN_ATTEMPTS;
}

/**
 * Log login attempt
 */
function logLoginAttempt($email, $success, $failure_reason = null) {
    try {
        $conn = getDBConnection();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $stmt = $conn->prepare("INSERT INTO login_attempts (email, ip_address, success, failure_reason) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $email, $ip_address, $success, $failure_reason);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        // Silently fail if there's an error
        error_log("Failed to log login attempt: " . $e->getMessage());
    }
}

/**
 * Register new user
 */
function registerUser($email, $password, $full_name, $phone_number = null) {
    $conn = getDBConnection();
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Email address already registered'];
    }
    $stmt->close();
    
    // Validate password length
    if (strlen($password) < 8) {
        $conn->close();
        return ['success' => false, 'message' => 'Password must be at least 8 characters long'];
    }
    
    // Validate password complexity
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password)) {
        $conn->close();
        return ['success' => false, 'message' => 'Password must contain at least one uppercase letter, one lowercase letter, and one number'];
    }
    
    // Hash password with bcrypt - cost of 12 for security
    $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    // Insert new user with email_verified=1 and status='active' so they can login immediately
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash, full_name, phone_number, user_type, status, email_verified) VALUES (?, ?, ?, ?, 'vendor', 'active', 1)");
    $stmt->bind_param("ssss", $email, $password_hash, $full_name, $phone_number);
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $stmt->close();
        $conn->close();
        return [
            'success' => true, 
            'message' => 'Registration successful! You can now login with your credentials.', 
            'user_id' => $user_id
        ];
    } else {
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'Registration failed: ' . $error];
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    // Check if user_id exists in session
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        return false;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Logout user and clean up session
 */
function logoutUser() {
    // Remove remember me token if exists
    if (isset($_COOKIE['remember_token'])) {
        try {
            $conn = getDBConnection();
            $token = $_COOKIE['remember_token'];
            
            $stmt = $conn->prepare("DELETE FROM login_sessions WHERE session_token = ?");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $stmt->close();
            $conn->close();
        } catch (Exception $e) {
            error_log("Failed to delete session token: " . $e->getMessage());
        }
        
        // Delete cookie
        setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
    }
    
    // Clear session
    session_unset();
    session_destroy();
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: userlogin.php");
        exit();
    }
}

/**
 * Require specific user type
 */
function requireUserType($required_type) {
    requireLogin();
    
    if ($_SESSION['user_type'] !== $required_type) {
        header("Location: unauthorized.php");
        exit();
    }
}

/**
 * Require admin login - redirect to admin login page if not admin
 */
function requireAdminLogin() {
    if (!isLoggedIn()) {
        header("Location: adminlogin.php");
        exit();
    }
    
    if ($_SESSION['user_type'] !== 'admin') {
        header("Location: unauthorized.php");
        exit();
    }
}
?>