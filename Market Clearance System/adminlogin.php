<?php
require_once 'config.php';
require_once 'auth_functions.php';

$error_message = '';
$success_message = '';

// Check for logout success message
if (isset($_GET['message']) && $_GET['message'] === 'logout_success') {
    $success_message = 'You have been logged out successfully.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // Validation
    if (empty($email) || empty($password)) {
        $error_message = "Please enter both email and password.";
    } else {
        // Authenticate user
        $result = authenticateUser($email, $password, $remember_me);
        
        if ($result['success']) {
            if ($result['user_type'] === 'admin') {
                // Redirect to admin panel
                header("Location: adminpanel.php");
                exit();
            } else {
                $error_message = "Access denied. Admin privileges required.";
            }
        } else {
            $error_message = $result['message'];
        }
    }
    
    // Prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Check if already logged in as admin
if (isLoggedIn() && $_SESSION['user_type'] === 'admin') {
    header("Location: adminpanel.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="adminlogin.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div class="form-blob">
                <img src="assets/images/blob.svg" alt="Blob" class="blob-image blob-image--1">
                <img src="assets/images/blob.svg" alt="Blob" class="blob-image blob-image--2">
                <img src="assets/images/blob.svg" alt="Blob" class="blob-image blob-image--3">
            </div>

            <div class="form-logo">
                <h2>ADMIN LOGIN</h2>
            </div>

            <!-- Error/Success Messages -->
            <?php if (!empty($error_message)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                    <i class="bx bx-error-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                    <i class="bx bx-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- LOGIN FORM -->
            <form class="form-box" method="POST" action="adminlogin.php">
                <div class="input-group">
                    <input type="email" id="email" name="email" class="input-field" value="admin@gmail.com" required>
                    <label for="email" class="floating-label">Email address</label>
                </div>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="input-field" required>
                    <label for="password" class="floating-label">Password</label>
                    <div class="eye-icon" onclick="togglePassword()">
                        <i class="bx bx-show" id="toggleIcon"></i>
                    </div>
                </div>

                <div class="input-group checkbox-group">
                    <div class="form-col remember-me">
                        <input type="checkbox" id="remember-me-checkbox" name="remember_me" class="checkbox-field">
                        <label for="remember-me-checkbox">Remember me</label>
                    </div>
                    <div class="form-col">
                        <a href="#" class="form-link">Forgot password?</a>
                    </div>
                </div>

                <!-- SIGN IN BUTTON -->
                <button type="submit" name="login" class="form-btn form-btn--submit">Sign In</button>
            </form>
            <!-- END LOGIN FORM -->

            <div class="form-divider">
                <p>Admin Access Only</p>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" class="form-link"><i class="bx bx-arrow-back"></i> Back to Home</a>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById("password");
            const toggleIcon = document.getElementById("toggleIcon");

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.className = "bx bx-hide";
            } else {
                passwordInput.type = "password";
                toggleIcon.className = "bx bx-show";
            }
        }


        // Auto-focus on password field if email is pre-filled
        document.addEventListener('DOMContentLoaded', function() {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            if (emailInput.value) {
                passwordInput.focus();
            }
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please enter both email and password.');
                return false;
            }
        });
    </script>
</body>
</html>