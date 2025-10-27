<?php
require_once 'config.php';
require_once 'auth_functions.php';

// Protect this page - require login
requireLogin();

$success_message = '';
$error_message = '';

// Get user information
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];
$user_email = $_SESSION['email'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $section = trim($_POST['section'] ?? '');
    
    // Validation
    if (empty($full_name) || empty($section)) {
        $error_message = "Please fill in all required fields.";
    } else {
        $conn = getDBConnection();
        
        // Create uploads directory if it doesn't exist
        $upload_dir = 'uploads/applications/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Insert vendor application record
        $stmt = $conn->prepare("INSERT INTO vendors (user_id, vendor_name, section, application_type, status) VALUES (?, ?, ?, 'new', 'pending')");
        $stmt->bind_param("iss", $user_id, $full_name, $section);
        
        if ($stmt->execute()) {
            $application_id = $stmt->insert_id;
            $stmt->close();
            
            // Handle file uploads
            $upload_success = true;
            if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
                $file_count = count($_FILES['documents']['name']);
                
                for ($i = 0; $i < $file_count; $i++) {
                    if ($_FILES['documents']['error'][$i] === UPLOAD_ERR_OK) {
                        $file_name = $_FILES['documents']['name'][$i];
                        $file_tmp = $_FILES['documents']['tmp_name'][$i];
                        $file_size = $_FILES['documents']['size'][$i];
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        // Validate file type
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
                        if (!in_array($file_ext, $allowed_extensions)) {
                            $error_message = "Invalid file type. Allowed: JPG, PNG, PDF, DOC, DOCX";
                            $upload_success = false;
                            break;
                        }
                        
                        // Validate file size (5MB max)
                        if ($file_size > 5 * 1024 * 1024) {
                            $error_message = "File size must be less than 5MB";
                            $upload_success = false;
                            break;
                        }
                        
                        // Generate unique filename
                        $new_filename = $application_id . '_' . time() . '_' . $i . '.' . $file_ext;
                        $file_path = $upload_dir . $new_filename;
                        
                        // Move uploaded file
                        if (move_uploaded_file($file_tmp, $file_path)) {
                            // Save file info to database
                            $doc_stmt = $conn->prepare("INSERT INTO vendor_documents (vendor_id, document_name, document_path, document_type, file_size) VALUES (?, ?, ?, ?, ?)");
                            $doc_stmt->bind_param("isssi", $application_id, $file_name, $file_path, $file_ext, $file_size);
                            $doc_stmt->execute();
                            $doc_stmt->close();
                        } else {
                            $error_message = "Failed to upload file: " . $file_name;
                            $upload_success = false;
                            break;
                        }
                    }
                }
            }
            
            if ($upload_success) {
                $success_message = "Application submitted successfully! Application ID: #" . $application_id;
                
                // Log activity
                try {
                    $log_stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity_type, details, ip_address) VALUES (?, 'application_submitted', ?, ?)");
                    $details = "Submitted new application: $full_name - $section";
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $log_stmt->bind_param("iss", $user_id, $details, $ip_address);
                    $log_stmt->execute();
                    $log_stmt->close();
                } catch (Exception $e) {
                    error_log("Failed to log activity: " . $e->getMessage());
                }
            }
            
        } else {
            $error_message = "Failed to submit application. Please try again.";
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Application - Daet Public Market</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #667eea 100%, #FFA07A 0%); 
      min-height: 100vh;
      padding-top: 100px;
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
      max-width: 700px;
      margin: 2rem auto;
      padding: 0 1rem;
    }

    .alert {
      border-radius: 10px;
      padding: 1rem 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .content-header {
      text-align: center;
      background-color: white;
      padding: 2rem;
      border-radius: 10px;
      margin-bottom: 2rem;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .content-header h2 {
      color: #667eea;
      margin-bottom: 0.5rem;
      font-size: 2rem;
      font-weight: bold;
    }

    .content-header p {
      color: #666;
    }

    .form-box {
      background-color: white;
      padding: 2rem;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    label {
      display: block;
      margin-bottom: 0.5rem;
      color: #667eea;
      font-weight: 600;
      font-size: 0.95rem;
    }

    .required {
      color: #e74c3c;
    }

    input[type="text"],
    select {
      width: 100%;
      padding: 0.75rem;
      margin-bottom: 1.5rem;
      border: 2px solid #e0e0e0;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.3s;
      background-color: #f8f9fa;
    }

    input[type="text"]:focus,
    select:focus {
      outline: none;
      border-color: #667eea;
      background-color: white;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .file-upload-wrapper {
      position: relative;
      margin-bottom: 1.5rem;
    }

    .file-upload-label {
      display: block;
      padding: 2rem;
      border: 2px dashed #667eea;
      border-radius: 8px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s;
      background-color: #f8f9fa;
    }

    .file-upload-label:hover {
      background-color: #e8f0fe;
      border-color: #5568d3;
    }

    .file-upload-label i {
      font-size: 3rem;
      color: #667eea;
      margin-bottom: 1rem;
    }

    input[type="file"] {
      display: none;
    }

    .file-list {
      margin-top: 1rem;
      padding: 1rem;
      background-color: #f8f9fa;
      border-radius: 8px;
    }

    .file-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0.5rem;
      margin-bottom: 0.5rem;
      background-color: white;
      border-radius: 5px;
      border: 1px solid #e0e0e0;
    }

    .file-item i {
      color: #667eea;
      margin-right: 0.5rem;
    }

    .form-btn {
      width: 100%;
      padding: 1rem;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }

    .form-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .form-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }

    @media (max-width: 991px) {
      .navbar-brand {
        font-size: 1.2rem;
      }
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-light bg-white py-3 fixed-top">
    <div class="container">
      <a class="navbar-brand" href="menu.php">
        <img src="assets/imgs/logo.jpeg" width="60" height="60" alt="Logo" onerror="this.style.display='none'">
        <span>Daet Public Market Office</span>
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
            <a class="nav-link active" href="application.php">Application</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="renewal.php">Renewal</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="profile.php">Profile</a>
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

    <div class="content-header">
      <h2><i class="fas fa-file-alt me-2"></i>New Application</h2>
      <p>Fill out the form below to apply for market clearance.</p>
    </div>

    <form class="form-box" method="POST" action="application.php" enctype="multipart/form-data">
      <label for="full_name">Full Name <span class="required">*</span></label>
      <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user_name); ?>" required>

      <label for="section">Section <span class="required">*</span></label>
      <select id="section" name="section" required>
        <option value="">Select a section</option>
        <option value="Fish Vendor">Fish Vendor</option>
        <option value="Vegetables Vendor">Vegetables Vendor</option>
        <option value="Fruit Vendor">Fruit Vendor</option>
        <option value="Meat Vendor">Meat Vendor</option>
        <option value="Poultry Vendor">Poultry Vendor</option>
        <option value="Dry Goods Vendor">Dry Goods Vendor</option>
        <option value="Rice & Grains Vendor">Rice & Grains Vendor</option>
        <option value="Clothing Vendor">Clothing Vendor</option>
        <option value="Other">Other</option>
      </select>

      <label for="documents">Upload Documents (Optional)</label>
      <div class="file-upload-wrapper">
        <label for="documents" class="file-upload-label">
          <i class="fas fa-cloud-upload-alt"></i>
          <p><strong>Click to upload</strong> or drag and drop</p>
          <p style="font-size: 0.9rem; color: #666; margin-top: 0.5rem;">JPG, PNG, PDF, DOC (Max 5MB per file)</p>
        </label>
        <input type="file" id="documents" name="documents[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" onchange="displaySelectedFiles(this)">
      </div>

      <div id="fileList" class="file-list" style="display: none;"></div>

      <button type="submit" name="submit_application" class="form-btn">
        <i class="fas fa-paper-plane"></i> Submit Application
      </button>
    </form>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
  <script>
    function displaySelectedFiles(input) {
      const fileList = document.getElementById('fileList');
      const files = input.files;
      
      if (files.length > 0) {
        fileList.style.display = 'block';
        fileList.innerHTML = '<h6 style="margin-bottom: 1rem; color: #667eea;"><i class="fas fa-paperclip"></i> Selected Files (' + files.length + '):</h6>';
        
        for (let i = 0; i < files.length; i++) {
          const fileSize = (files[i].size / 1024).toFixed(2);
          const fileItem = document.createElement('div');
          fileItem.className = 'file-item';
          fileItem.innerHTML = `
            <span><i class="fas fa-file"></i> ${files[i].name} (${fileSize} KB)</span>
          `;
          fileList.appendChild(fileItem);
        }
      } else {
        fileList.style.display = 'none';
      }
    }

    // Close navbar on mobile when clicking a link
    document.querySelectorAll('.nav-link').forEach(link => {
      link.addEventListener('click', function() {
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