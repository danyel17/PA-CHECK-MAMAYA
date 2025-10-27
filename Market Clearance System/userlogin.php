<?php
require_once 'config.php';
require_once 'auth_functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: menu.php");
    exit();
}

$error_message = '';
$success_message = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        $error_message = "Please enter both email and password";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format";
    } else {
        // Check if account is locked
        if (isAccountLocked($email)) {
            $error_message = "Too many failed login attempts. Please try again in 15 minutes.";
        } else {
            // Authenticate user
            $result = authenticateUser($email, $password, $remember_me);
            
            if ($result['success']) {
                // Redirect based on user type
                if ($_SESSION['user_type'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: menu.php");
                }
                exit();
            } else {
                $error_message = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form - Daet Public Market</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Variables */
        :root {
          --color-background: #f9f7f6;
          --color-text: #000000;
          --color-border: #ffe5d0;
          --color-placeholder: #a3b8c9;
          --color-primary: #667eea;
          --color-primary-hover: #fcb07e;
          --color-link: #fcb07e;
          --color-divider: #ffe5d0;
          --color-social-hover: #fff7f0;
          --color-floating-label: #fcb07e;
          --color-white: #fff;
          --color-accent: #000000;
          --color-accent-hover: #ffd6b3;
          --color-error: #e74c3c;
          --color-success: #27ae60;
        }

        /* Reset */
        * {
          margin: 0;
          padding: 0;
          box-sizing: border-box;
          font-family: "DM Sans", sans-serif;
        }

        body {
          background: linear-gradient(135deg, #667eea 0%, #FFA07A 100%);
          color: var(--color-text);
          min-height: 100vh;
        }

        .container {
          display: flex;
          align-items: center;
          justify-content: center;
          min-height: 100vh;
          padding: 40px 20px;
        }

        /* Form box */
        .form-container {
          position: relative;
          background: linear-gradient(120deg, #fff 60%, #FFA07A 100%);
          padding: 50px 40px;
          width: 100%;
          max-width: 450px;
          border-radius: 18px;
          border: 2px solid var(--color-border);
          box-shadow: 0 8px 32px rgba(124, 196, 207, 0.08);
          overflow: hidden;
        }

        .form-logo {
          text-align: center;
          margin-bottom: 15px;
        }

        .form-logo h2 {
          font-size: 36px;
          font-weight: bold;
          color: #2d3a4a;
          letter-spacing: 2px;
        }

        .form-header p {
          color: var(--color-placeholder);
          text-align: center;
        }

        .form-header h1 {
          font-size: 28px;
          color: var(--color-accent);
          margin-top: 10px;
          letter-spacing: 1px;
          text-align: center;
        }

        /* Alert Messages */
        .alert {
          padding: 12px 16px;
          border-radius: 8px;
          margin-bottom: 20px;
          font-size: 14px;
          display: none;
        }

        .alert.show {
          display: block;
        }

        .alert-error {
          background-color: #fee;
          color: var(--color-error);
          border: 1px solid #fcc;
        }

        .alert-success {
          background-color: #efe;
          color: var(--color-success);
          border: 1px solid #cfc;
        }

        /* Inputs */
        .form-box {
          display: flex;
          flex-direction: column;
          gap: 20px;
          margin-top: 40px;
        }

        .input-group {
          position: relative;
          display: flex;
        }

        .input-field {
          height: 48px;
          padding-inline: 14px;
          border: 2px solid var(--color-border);
          border-radius: 10px;
          width: 100%;
          outline: none;
          background: #fff7f0;
          color: var(--color-text);
          font-size: 16px;
        }

        .floating-label {
          position: absolute;
          top: 50%;
          left: 12px;
          transform: translateY(-50%);
          color: var(--color-placeholder);
          background-color: transparent;
          padding-inline: 6px;
          transition: all 0.3s ease;
          pointer-events: none;
          font-weight: 500;
        }

        .input-field:focus ~ .floating-label,
        .input-field:not(:placeholder-shown) ~ .floating-label {
          top: 0;
          left: 12px;
          transform: translateY(-50%);
          font-size: 12px;
          color: var(--color-primary);
          background: #fff7f0;
        }

        .input-field:focus {
          border-color: var(--color-primary);
          background: #eaf6fa;
        }

        .eye-icon {
          position: absolute;
          right: 15px;
          top: 50%;
          transform: translateY(-50%);
          cursor: pointer;
          font-size: 20px;
          color: var(--color-placeholder);
          transition: color 0.3s;
        }

        .eye-icon:hover {
          color: var(--color-accent);
        }

        /* Checkbox + links */
        .checkbox-group {
          display: flex;
          align-items: center;
          justify-content: space-between;
          gap: 10px;
          font-size: 14px;
        }

        .remember-me {
          display: flex;
          align-items: center;
          gap: 5px;
        }

        .checkbox-field {
          cursor: pointer;
        }

        .form-link {
          color: var(--color-link);
          font-weight: 500;
          transition: color 0.2s;
          text-decoration: none;
        }

        .form-link:hover {
          color: var(--color-accent);
        }

        /* Buttons */
        .form-btn {
          display: flex;
          justify-content: center;
          align-items: center;
          height: 48px;
          background: none;
          border: none;
          outline: none;
          border-radius: 10px;
          cursor: pointer;
          font-size: 16px;
        }

        .form-btn--submit {
          background: linear-gradient(90deg, var(--color-primary) 60%, var(--color-accent) 100%);
          color: var(--color-white);
          font-size: 16px;
          font-weight: 600;
          margin-top: 20px;
          transition: background 0.3s ease;
          box-shadow: 0 2px 8px rgba(252, 176, 126, 0.08);
        }

        .form-btn--submit:hover {
          background: linear-gradient(90deg, var(--color-accent-hover) 60%, var(--color-primary-hover) 100%);
        }

        .form-btn--submit:disabled {
          opacity: 0.6;
          cursor: not-allowed;
        }

        /* Divider */
        .form-divider {
          display: flex;
          align-items: center;
          gap: 20px;
          font-size: 14px;
          color: var(--color-placeholder);
          margin: 20px 0;
          text-align: center;
        }

        /* Responsive */
        @media (max-width: 480px) {
          .form-container {
            padding: 40px 20px;
            border-radius: 12px;
          }

          .form-header h1 {
            font-size: 22px;
          }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div class="form-logo">
                <h2>MCS</h2>
            </div>

            <div class="form-header">
                <p>Please enter your details</p>
                <h1>Welcome to Daet Public Market Office</h1>
            </div>

            <!-- Display Error/Success Messages -->
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error show">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success show">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- LOGIN FORM -->
            <form class="form-box" method="POST" action="userlogin.php">
                <div class="input-group">
                    <input type="email" id="email" name="email" class="input-field" placeholder=" " 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    <label for="email" class="floating-label">Email address</label>
                </div>

                <div class="input-group">
                    <input type="password" id="password" name="password" class="input-field" placeholder=" " required>
                    <label for="password" class="floating-label">Password</label>
                    <div class="eye-icon" onclick="togglePassword()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </div>
                </div>

                <div class="input-group checkbox-group">
                    <div class="remember-me">
                        <input type="checkbox" id="remember_me" name="remember_me" class="checkbox-field">
                        <label for="remember_me">Remember me</label>
                    </div>
                    <div>
                        <a href="forgot_password.php" class="form-link">Forgot password?</a>
                    </div>
                </div>

                <button type="submit" class="form-btn form-btn--submit">Sign In</button>
            </form>
            <!-- END LOGIN FORM -->

            <div class="form-divider">
                <p>Don't have an account? <a href="registrationform.php" class="form-link">Sign up</a></p>
            </div>
        </div>
    </div>

    <script>
      function togglePassword() {
        const passwordInput = document.getElementById("password");
        const eyeIcon = document.querySelector(".eye-icon");

        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            eyeIcon.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
            `;
        } else {
            passwordInput.type = "password";
            eyeIcon.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            `;
        }
      }
    </script>
</body>
</html>