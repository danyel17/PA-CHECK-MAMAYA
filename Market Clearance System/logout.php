<?php
require_once 'config.php';
require_once 'auth_functions.php';

// Log the logout activity if user is logged in
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $email = $_SESSION['email'] ?? 'Unknown';
    $user_type = $_SESSION['user_type'] ?? 'unknown';
    
    // Log to database (optional)
    try {
        $conn = getDBConnection();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity_type, ip_address, user_agent, details) VALUES (?, 'logout', ?, ?, ?)");
        $details = "User logged out: $email (Type: $user_type)";
        $stmt->bind_param("isss", $user_id, $ip_address, $user_agent, $details);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        // Silent fail - logging is not critical
        error_log("Failed to log logout activity: " . $e->getMessage());
    }
}

// Perform logout
logoutUser();

// Determine redirect based on user type
$redirect_url = 'userlogin.php';
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    $redirect_url = 'adminlogin.php';
}

// Redirect to appropriate login page with success message
header("Location: $redirect_url?message=logout_success");
exit();
?>