<?php
require_once 'config.php';
require_once 'auth_functions.php';

// Protect this page - require login
requireLogin();

$success_message = '';
$error_message = '';

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Fetch user data from database
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT email, full_name, phone_number, user_type, status, email_verified, created_at, last_login FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // User not found - logout and redirect
    logoutUser();
    header("Location: userlogin.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    
    // Validation
    if (empty($full_name)) {
        $error_message = "Full name is required.";
    } else {
        // Update user profile
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone_number = ?, updated_at = NOW() WHERE user_id = ?");
        $stmt->bind_param("ssi", $full_name, $phone_number, $user_id);
        
        if ($stmt->execute()) {
            // Update session data
            $_SESSION['full_name'] = $full_name;
            
            // Refresh user data
            $user['full_name'] = $full_name;
            $user['phone_number'] = $phone_number;
            
            $success_message = "Profile updated successfully!";
            
            // Log activity
            try {
                $log_stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity_type, details) VALUES (?, 'profile_update', ?)");
                $details = "Profile updated: " . $full_name;
                $log_stmt->bind_param("is", $user_id, $details);
                $log_stmt->execute();
                $log_stmt->close();
            } catch (Exception $e) {
                error_log("Failed to log profile update: " . $e->getMessage());
            }
        } else {
            $error_message = "Failed to update profile. Please try again.";
        }
        $stmt->close();
    }
}

// Get user statistics (placeholder for now)
$stats = [
    'applications' => 0,
    'approved' => 0,
    'pending' => 0
];

$conn->close();

// Split full name into first and last name
$name_parts = explode(' ', $user['full_name'], 2);
$first_name = $name_parts[0] ?? '';
$last_name = $name_parts[1] ?? '';

// Generate vendor ID
$vendor_id = 'MCS' . date('Y') . str_pad($user_id, 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Market Clearance System | Profile</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #667eea 100%, #FFA07A 0%); 
      min-height: 100vh;
      padding-top: 100px;
      padding-bottom: 3rem;
    }

    .navbar {
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .navbar-brand {
      display: flex;
      align-items: center;
      gap: 15px;
      font-weight: bold;
      color: #667eea !important;
      font-size: 1.5rem;
    }

    .navbar-brand img {
      border-radius: 10px;
    }

    .nav-link {
      color: #333 !important;
      font-weight: 500;
      padding: 0.5rem 1rem !important;
      margin: 0 0.25rem;
      border-radius: 5px;
      transition: all 0.3s;
    }

    .nav-link:hover,
    .nav-link.active {
      background-color: #667eea;
      color: white !important;
    }

    main {
      max-width: 1200px;
      margin: 2rem auto;
      padding: 0 1rem;
    }

    .alert {
      border-radius: 10px;
      padding: 1rem 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .profile-header {
      background-color: white;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      margin-bottom: 2rem;
      text-align: center;
    }

    .profile-header h1 {
      color: #667eea;
      margin-bottom: 0.5rem;
      font-size: 2.5rem;
      font-weight: bold;
    }

    .profile-avatar {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .profile-avatar i {
      font-size: 4rem;
      color: white;
    }

    .badge {
      display: inline-block;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: 600;
      margin-top: 0.5rem;
    }

    .badge-success {
      background-color: #28a745;
      color: white;
    }

    .badge-warning {
      background-color: #ffc107;
      color: #333;
    }

    .profile-content {
      background-color: white;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .profile-section {
      margin-bottom: 2rem;
    }

    .profile-section h2 {
      color: #667eea;
      font-size: 1.5rem;
      margin-bottom: 1.5rem;
      padding-bottom: 0.5rem;
      border-bottom: 2px solid #667eea;
    }

    .info-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-bottom: 1rem;
    }

    .info-item {
      display: flex;
      flex-direction: column;
    }

    .info-item label {
      color: #667eea;
      font-weight: 600;
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .info-item input,
    .info-item select,
    .info-item textarea {
      padding: 0.75rem;
      border: 2px solid #e0e0e0;
      border-radius: 8px;
      font-size: 1rem;
      transition: all 0.3s;
      background-color: #f8f9fa;
    }

    .info-item input:focus,
    .info-item select:focus,
    .info-item textarea:focus {
      outline: none;
      border-color: #667eea;
      background-color: white;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .info-item input:disabled {
      background-color: #f8f9fa;
      cursor: not-allowed;
    }

    .btn-group-profile {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 2rem;
      flex-wrap: wrap;
    }

    .btn-profile {
      padding: 0.75rem 2rem;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .btn-primary-profile {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .btn-primary-profile:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(102, 126, 234, 0.4);
    }

    .btn-secondary-profile {
      background-color: #6c757d;
      color: white;
    }

    .btn-secondary-profile:hover {
      background-color: #5a6268;
      transform: translateY(-2px);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }

    .stat-card {
      background: linear-gradient(135deg, #667eea, #764ba2);
      padding: 1.5rem;
      border-radius: 10px;
      color: white;
      text-align: center;
      box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
      transition: transform 0.3s;
    }

    .stat-card:hover {
      transform: translateY(-5px);
    }

    .stat-card i {
      font-size: 2.5rem;
      margin-bottom: 0.5rem;
      opacity: 0.9;
    }

    .stat-card .stat-number {
      font-size: 2rem;
      font-weight: bold;
      margin-bottom: 0.25rem;
    }

    .stat-card .stat-label {
      font-size: 0.9rem;
      opacity: 0.9;
    }

    @media (max-width: 991px) {
      .navbar-brand {
        font-size: 1.2rem;
      }

      .profile-header h1 {
        font-size: 2rem;
      }
    }

    @media (max-width: 576px) {
      .profile-header h1 {
        font-size: 1.5rem;
      }

      .info-row {
        grid-template-columns: 1fr;
      }

      .btn-group-profile {
        flex-direction: column;
      }

      .btn-profile {
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-light bg-white py-3 fixed-top">
    <div class="container">
      <a class="navbar-brand" href="menu.php">
        <img src="assets/imgs/logo.jpeg" width="60" height="60" alt="Logo" onerror="this.style.display='none'">
        <span>Market Clearance System</span>
      </a>
      
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
        data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" 
        aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link" href="menu.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="application.php">Application</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="renewal.php">Renewal</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="profile.php">Profile</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="logout.php" onclick="return confirm('Are you sure you want to logout?')">
              <i class="fas fa-sign-out-alt"></i> Logout
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main>
    <!-- Success/Error Messages -->
    <?php if (!empty($success_message)): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="profile-header">
      <div class="profile-avatar">
        <i class="fas fa-user"></i>
      </div>
      <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
      <p class="text-muted">Vendor ID: <?php echo htmlspecialchars($vendor_id); ?></p>
      <?php if ($user['email_verified']): ?>
        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Email Verified</span>
      <?php else: ?>
        <span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> Email Not Verified</span>
      <?php endif; ?>
    </div>

    <div class="profile-content">
      <!-- Account Statistics -->
      <div class="profile-section">
        <h2><i class="fas fa-chart-line me-2"></i>Account Overview</h2>
        <div class="stats-grid">
          <div class="stat-card">
            <i class="fas fa-file-alt"></i>
            <div class="stat-number"><?php echo $stats['applications']; ?></div>
            <div class="stat-label">Active Applications</div>
          </div>
          <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <div class="stat-number"><?php echo $stats['approved']; ?></div>
            <div class="stat-label">Approved Clearances</div>
          </div>
          <div class="stat-card">
            <i class="fas fa-clock"></i>
            <div class="stat-number"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">Pending Renewals</div>
          </div>
        </div>
      </div>

      <!-- Personal Information -->
      <div class="profile-section">
        <h2><i class="fas fa-user me-2"></i>Personal Information</h2>
        <form id="profileForm" method="POST" action="profile.php">
          <div class="info-row">
            <div class="info-item">
              <label for="full_name">Full Name *</label>
              <input type="text" id="full_name" name="full_name" 
                     value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                     required disabled>
            </div>
            <div class="info-item">
              <label for="email">Email Address</label>
              <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
              <small class="text-muted">Email cannot be changed</small>
            </div>
          </div>
          
          <div class="info-row">
            <div class="info-item">
              <label for="phone_number">Phone Number</label>
              <input type="tel" id="phone_number" name="phone_number" 
                     value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" 
                     placeholder="+63 912 345 6789" disabled>
            </div>
            <div class="info-item">
              <label for="user_type">Account Type</label>
              <input type="text" id="user_type" 
                     value="<?php echo ucfirst(htmlspecialchars($user['user_type'])); ?>" disabled>
              <small class="text-muted">Account type cannot be changed</small>
            </div>
          </div>

          <div class="info-row">
            <div class="info-item">
              <label for="created_at">Member Since</label>
              <input type="text" id="created_at" 
                     value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled>
            </div>
            <div class="info-item">
              <label for="last_login">Last Login</label>
              <input type="text" id="last_login" 
                     value="<?php echo $user['last_login'] ? date('F d, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?>" disabled>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="btn-group-profile">
            <button type="button" class="btn-profile btn-primary-profile" id="editBtn">
              <i class="fas fa-edit"></i> Edit Profile
            </button>
            <button type="submit" name="update_profile" class="btn-profile btn-primary-profile" id="saveBtn" style="display: none;">
              <i class="fas fa-save"></i> Save Changes
            </button>
            <button type="button" class="btn-profile btn-secondary-profile" id="cancelBtn" style="display: none;">
              <i class="fas fa-times"></i> Cancel
            </button>
          </div>
        </form>
      </div>
    </div>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
  <script>
    // Edit profile functionality
    const editBtn = document.getElementById('editBtn');
    const saveBtn = document.getElementById('saveBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const fullNameInput = document.getElementById('full_name');
    const phoneInput = document.getElementById('phone_number');
    
    let originalFullName = fullNameInput.value;
    let originalPhone = phoneInput.value;

    editBtn.addEventListener('click', () => {
      // Save original values
      originalFullName = fullNameInput.value;
      originalPhone = phoneInput.value;

      // Enable editable inputs
      fullNameInput.disabled = false;
      phoneInput.disabled = false;

      // Toggle buttons
      editBtn.style.display = 'none';
      saveBtn.style.display = 'flex';
      cancelBtn.style.display = 'flex';

      // Focus on first input
      fullNameInput.focus();
    });

    cancelBtn.addEventListener('click', () => {
      // Restore original values
      fullNameInput.value = originalFullName;
      phoneInput.value = originalPhone;

      // Disable inputs
      fullNameInput.disabled = true;
      phoneInput.disabled = true;

      // Toggle buttons
      editBtn.style.display = 'flex';
      saveBtn.style.display = 'none';
      cancelBtn.style.display = 'none';
    });

    // Close navbar on mobile when clicking a link
    document.querySelectorAll('.nav-link').forEach(link => {
      link.addEventListener('click', function(e) {
        if (this.getAttribute('href') !== 'logout.php') {
          const navbarCollapse = document.getElementById('navbarSupportedContent');
          const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
          if (bsCollapse) {
            bsCollapse.hide();
          }
        }
      });
    });
  </script>
</body>
</html>