<?php
// Turn off all error reporting for AJAX requests to prevent HTML output
if (isset($_POST['action'])) {
    error_reporting(0);
    ini_set('display_errors', 0);
}

require_once 'config.php';
require_once 'auth_functions.php';

// Protect this page - require admin login
requireAdminLogin();

$success_message = '';
$error_message = '';

// Get admin information
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['full_name'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'approve_vendor':
            // Ensure we only output JSON
            ob_clean();
            
            try {
                $vendor_id = (int)($_POST['vendor_id'] ?? 0);
                $notes = trim($_POST['notes'] ?? '');
                
                if ($vendor_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid vendor ID.']);
                    exit;
                }
                
                $conn = getDBConnection();
                if (!$conn) {
                    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                    exit;
                }
                
                // Start transaction
                $conn->begin_transaction();
                
                // Check if vendor exists and is pending
                $stmt = $conn->prepare("SELECT vendor_id, vendor_name, user_id, status FROM vendors WHERE vendor_id = ?");
                $stmt->bind_param("i", $vendor_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $vendor = $result->fetch_assoc();
                $stmt->close();
                
                if (!$vendor) {
                    $conn->rollback();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Vendor application not found.']);
                    exit;
                }
                
                if ($vendor['status'] !== 'pending') {
                    $conn->rollback();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'This application has already been reviewed.']);
                    exit;
                }
                
                // Update vendor status
                $stmt = $conn->prepare("UPDATE vendors SET status = 'approved', reviewed_date = NOW(), reviewed_by = ?, admin_notes = ? WHERE vendor_id = ?");
                $stmt->bind_param("isi", $admin_id, $notes, $vendor_id);
                
                if (!$stmt->execute()) {
                    $conn->rollback();
                    $stmt->close();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Failed to approve vendor application.']);
                    exit;
                }
                $stmt->close();
                
                // Log activity
                $log_stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity_type, details, ip_address, user_agent) VALUES (?, 'vendor_approved', ?, ?, ?)");
                $details = "Approved vendor application ID: {$vendor_id} - {$vendor['vendor_name']}";
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                $log_stmt->bind_param("isss", $admin_id, $details, $ip_address, $user_agent);
                $log_stmt->execute();
                $log_stmt->close();
                
                // Commit transaction
                $conn->commit();
                $conn->close();
                
                echo json_encode(['success' => true, 'message' => 'Vendor application approved successfully!']);
                exit;
                
            } catch (Exception $e) {
                if (isset($conn)) {
                    $conn->rollback();
                    $conn->close();
                }
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'reject_vendor':
            // Ensure we only output JSON
            ob_clean();
            
            try {
                $vendor_id = (int)($_POST['vendor_id'] ?? 0);
                $notes = trim($_POST['notes'] ?? '');
                
                if ($vendor_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid vendor ID.']);
                    exit;
                }
                
                $conn = getDBConnection();
                if (!$conn) {
                    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                    exit;
                }
                
                // Start transaction
                $conn->begin_transaction();
                
                // Check if vendor exists and is pending
                $stmt = $conn->prepare("SELECT vendor_id, vendor_name, user_id, status FROM vendors WHERE vendor_id = ?");
                $stmt->bind_param("i", $vendor_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $vendor = $result->fetch_assoc();
                $stmt->close();
                
                if (!$vendor) {
                    $conn->rollback();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Vendor application not found.']);
                    exit;
                }
                
                if ($vendor['status'] !== 'pending') {
                    $conn->rollback();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'This application has already been reviewed.']);
                    exit;
                }
                
                // Update vendor status
                $stmt = $conn->prepare("UPDATE vendors SET status = 'rejected', reviewed_date = NOW(), reviewed_by = ?, admin_notes = ? WHERE vendor_id = ?");
                $stmt->bind_param("isi", $admin_id, $notes, $vendor_id);
                
                if (!$stmt->execute()) {
                    $conn->rollback();
                    $stmt->close();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Failed to reject vendor application.']);
                    exit;
                }
                $stmt->close();
                
                // Log activity
                $log_stmt = $conn->prepare("INSERT INTO user_activity_log (user_id, activity_type, details, ip_address, user_agent) VALUES (?, 'vendor_rejected', ?, ?, ?)");
                $details = "Rejected vendor application ID: {$vendor_id} - {$vendor['vendor_name']}";
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                $log_stmt->bind_param("isss", $admin_id, $details, $ip_address, $user_agent);
                $log_stmt->execute();
                $log_stmt->close();
                
                // Commit transaction
                $conn->commit();
                $conn->close();
                
                echo json_encode(['success' => true, 'message' => 'Vendor application rejected.']);
                exit;
                
            } catch (Exception $e) {
                if (isset($conn)) {
                    $conn->rollback();
                    $conn->close();
                }
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'update_profile':
            try {
                // Get and validate input data
                $new_name = trim($_POST['admin_name'] ?? '');
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                // Validate admin name
                if (empty($new_name)) {
                    echo json_encode(['success' => false, 'message' => 'Admin name is required.']);
                    exit;
                }
                
                if (strlen($new_name) < 2 || strlen($new_name) > 50) {
                    echo json_encode(['success' => false, 'message' => 'Admin name must be between 2 and 50 characters.']);
                    exit;
                }
                
                // Validate password fields if password change is requested
                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        echo json_encode(['success' => false, 'message' => 'Current password is required to change password.']);
                        exit;
                    }
                    
                    if ($new_password !== $confirm_password) {
                        echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
                        exit;
                    }
                    
                    if (strlen($new_password) < 8) {
                        echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long.']);
                        exit;
                    }
                    
                    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $new_password)) {
                        echo json_encode(['success' => false, 'message' => 'New password must contain at least one lowercase letter, one uppercase letter, and one number.']);
                        exit;
                    }
                }
                
                $conn = getDBConnection();
                if (!$conn) {
                    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                    exit;
                }
                
                // Start transaction
                $conn->begin_transaction();
                
                // Verify current password if password change is requested
                if (!empty($new_password)) {
                    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ? AND user_type = 'admin'");
                    $stmt->bind_param("i", $admin_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                    $stmt->close();
                    
                    if (!$user) {
                        $conn->rollback();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Admin user not found.']);
                        exit;
                    }
                    
                    if (!password_verify($current_password, $user['password_hash'])) {
                        $conn->rollback();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
                        exit;
                    }
                }
                
                // Update admin name
                $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE user_id = ? AND user_type = 'admin'");
                $stmt->bind_param("si", $new_name, $admin_id);
                if (!$stmt->execute()) {
                    $conn->rollback();
                    $stmt->close();
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Failed to update admin name.']);
                    exit;
                }
                $stmt->close();
                
                // Update password if provided
                if (!empty($new_password)) {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ? AND user_type = 'admin'");
                    $stmt->bind_param("si", $new_password_hash, $admin_id);
                    if (!$stmt->execute()) {
                        $conn->rollback();
                        $stmt->close();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Failed to update password.']);
                        exit;
                    }
                    $stmt->close();
                }
                
                // Handle profile picture upload
                $profile_pic_filename = null;
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/admin/';
                    
                    // Create upload directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            $conn->rollback();
                            $conn->close();
                            echo json_encode(['success' => false, 'message' => 'Failed to create upload directory.']);
                            exit;
                        }
                    }
                    
                    // Validate file
                    $file_info = pathinfo($_FILES['profile_pic']['name']);
                    $extension = strtolower($file_info['extension'] ?? '');
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (!in_array($extension, $allowed_extensions)) {
                        $conn->rollback();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload JPG, PNG, or GIF.']);
                        exit;
                    }
                    
                    // Check file size (2MB limit)
                    if ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
                        $conn->rollback();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'File size must be less than 2MB.']);
                        exit;
                    }
                    
                    // Generate unique filename
                    $profile_pic_filename = 'admin_' . $admin_id . '_' . time() . '.' . $extension;
                    $upload_path = $upload_dir . $profile_pic_filename;
                    
                    // Move uploaded file
                    if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                        $conn->rollback();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Failed to upload profile picture.']);
                        exit;
                    }
                    
                    // Ensure admin profile exists
                    $stmt = $conn->prepare("SELECT admin_id FROM admin_profiles WHERE admin_id = ?");
                    $stmt->bind_param("i", $admin_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $stmt->close();
                    
                    if ($result->num_rows === 0) {
                        // Create admin profile if it doesn't exist
                        $stmt = $conn->prepare("INSERT INTO admin_profiles (admin_id, site_name) VALUES (?, 'Daet Public Market Clearance System')");
                        $stmt->bind_param("i", $admin_id);
                        if (!$stmt->execute()) {
                            $conn->rollback();
                            $stmt->close();
                            $conn->close();
                            echo json_encode(['success' => false, 'message' => 'Failed to create admin profile.']);
                            exit;
                        }
                        $stmt->close();
                    }
                    
                    // Update profile picture in database
                    $stmt = $conn->prepare("UPDATE admin_profiles SET profile_photo = ? WHERE admin_id = ?");
                    $stmt->bind_param("si", $profile_pic_filename, $admin_id);
                    if (!$stmt->execute()) {
                        $conn->rollback();
                        $stmt->close();
                        $conn->close();
                        echo json_encode(['success' => false, 'message' => 'Failed to update profile picture in database.']);
                        exit;
                    }
                    $stmt->close();
                }
                
                // Commit transaction
                $conn->commit();
                
                // Update session
                $_SESSION['full_name'] = $new_name;
                
                // Prepare response
                $response = ['success' => true, 'message' => 'Profile updated successfully!'];
                if ($profile_pic_filename) {
                    $response['profile_pic'] = $profile_pic_filename;
                }
                if (!empty($new_password)) {
                    $response['password_changed'] = true;
                }
                
                $conn->close();
                echo json_encode($response);
                exit;
                
            } catch (Exception $e) {
                if (isset($conn)) {
                    $conn->rollback();
                    $conn->close();
                }
                echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
                exit;
            }
            
        case 'save_settings':
            $site_name = trim($_POST['site_name'] ?? '');
            
            if (empty($site_name)) {
                echo json_encode(['success' => false, 'message' => 'Site name is required.']);
                exit;
            }
            
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO admin_profiles (admin_id, site_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE site_name = ?");
            $stmt->bind_param("iss", $admin_id, $site_name, $site_name);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Settings saved successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save settings.']);
            }
            $stmt->close();
            $conn->close();
            exit;
            
        case 'upload_media':
            // Ensure we only output JSON
            ob_clean();
            
            try {
                $media_type = $_POST['media_type'] ?? '';
                $title = trim($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($media_type) || !in_array($media_type, ['video', 'image'])) {
                    echo json_encode(['success' => false, 'message' => 'Invalid media type.']);
                    exit;
                }
                
                if (!isset($_FILES['media_file']) || $_FILES['media_file']['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
                    exit;
                }
                
                $file = $_FILES['media_file'];
                $file_info = pathinfo($file['name']);
                $extension = strtolower($file_info['extension'] ?? '');
                
                // Validate file type and size
                if ($media_type === 'video') {
                    $allowed_extensions = ['mp4', 'avi', 'mov', 'wmv', 'webm'];
                    $max_size = 50 * 1024 * 1024; // 50MB
                    $upload_dir = 'assets/videos/';
                } else {
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    $max_size = 10 * 1024 * 1024; // 10MB
                    $upload_dir = 'assets/imgs/';
                }
                
                if (!in_array($extension, $allowed_extensions)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid file type for ' . $media_type . '.']);
                    exit;
                }
                
                if ($file['size'] > $max_size) {
                    echo json_encode(['success' => false, 'message' => 'File size too large. Max size: ' . ($max_size / (1024*1024)) . 'MB']);
                    exit;
                }
                
                // Create upload directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory.']);
                        exit;
                    }
                }
                
                // Generate unique filename
                $filename = $media_type . '_' . time() . '.' . $extension;
                $upload_path = $upload_dir . $filename;
                
                // Move uploaded file
                if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                    echo json_encode(['success' => false, 'message' => 'Failed to upload file.']);
                    exit;
                }
                
                // Check if media_files table exists, create if not
                $conn = getDBConnection();
                
                // Check if table exists
                $table_check = $conn->query("SHOW TABLES LIKE 'media_files'");
                if ($table_check->num_rows === 0) {
                    // Create the table
                    $create_table_sql = "
                    CREATE TABLE media_files (
                        media_id INT AUTO_INCREMENT PRIMARY KEY,
                        file_name VARCHAR(255) NOT NULL,
                        file_path VARCHAR(500) NOT NULL,
                        file_type ENUM('video', 'image') NOT NULL,
                        file_size BIGINT NOT NULL,
                        mime_type VARCHAR(100) NOT NULL,
                        title VARCHAR(255) DEFAULT NULL,
                        description TEXT DEFAULT NULL,
                        is_active BOOLEAN DEFAULT TRUE,
                        display_order INT DEFAULT 0,
                        uploaded_by INT NOT NULL,
                        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON DELETE CASCADE,
                        INDEX idx_file_type (file_type),
                        INDEX idx_is_active (is_active),
                        INDEX idx_display_order (display_order)
                    )";
                    
                    if (!$conn->query($create_table_sql)) {
                        echo json_encode(['success' => false, 'message' => 'Failed to create media_files table: ' . $conn->error]);
                        exit;
                    }
                }
                
                // Save to database
                $stmt = $conn->prepare("INSERT INTO media_files (file_name, file_path, file_type, file_size, mime_type, title, description, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt) {
                    echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
                    exit;
                }
                
                $stmt->bind_param("sssisssi", $filename, $upload_path, $file['size'], $file['type'], $title, $description, $admin_id);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => ucfirst($media_type) . ' uploaded successfully!', 'file_path' => $upload_path]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to save file information to database: ' . $stmt->error]);
                }
                
                $stmt->close();
                $conn->close();
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Upload error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'remove_media':
            // Ensure we only output JSON
            ob_clean();
            
            try {
                $media_type = $_POST['media_type'] ?? '';
                
                if (empty($media_type) || !in_array($media_type, ['video', 'image'])) {
                    echo json_encode(['success' => false, 'message' => 'Invalid media type.']);
                    exit;
                }
                
                $conn = getDBConnection();
                
                // Check if table exists first
                $table_check = $conn->query("SHOW TABLES LIKE 'media_files'");
                if ($table_check->num_rows === 0) {
                    echo json_encode(['success' => false, 'message' => 'Media files table does not exist.']);
                    exit;
                }
                
                // Get current media file info
                $stmt = $conn->prepare("SELECT file_path FROM media_files WHERE file_type = ? AND is_active = TRUE ORDER BY uploaded_at DESC LIMIT 1");
                if (!$stmt) {
                    echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
                    exit;
                }
                
                $stmt->bind_param("s", $media_type);
                $stmt->execute();
                $result = $stmt->get_result();
                $media = $result->fetch_assoc();
                $stmt->close();
                
                if ($media) {
                    // Delete file from filesystem
                    if (file_exists($media['file_path'])) {
                        unlink($media['file_path']);
                    }
                    
                    // Mark as inactive in database
                    $stmt = $conn->prepare("UPDATE media_files SET is_active = FALSE WHERE file_type = ? AND is_active = TRUE");
                    if ($stmt) {
                        $stmt->bind_param("s", $media_type);
                        $stmt->execute();
                        $stmt->close();
                    }
                    
                    echo json_encode(['success' => true, 'message' => ucfirst($media_type) . ' removed successfully!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'No ' . $media_type . ' found to remove.']);
                }
                
                $conn->close();
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Remove error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'get_vendor_details':
            // Ensure we only output JSON
            ob_clean();
            
            try {
                $vendor_id = (int)($_POST['vendor_id'] ?? 0);
                
                if ($vendor_id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid vendor ID.']);
                    exit;
                }
                
                $conn = getDBConnection();
                if (!$conn) {
                    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                    exit;
                }
                
                // Get vendor details
                $stmt = $conn->prepare("
                    SELECT v.*, u.email, u.full_name as user_name 
                    FROM vendors v 
                    JOIN users u ON v.user_id = u.user_id 
                    WHERE v.vendor_id = ?
                ");
                $stmt->bind_param("i", $vendor_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $vendor = $result->fetch_assoc();
                $stmt->close();
                
                if (!$vendor) {
                    $conn->close();
                    echo json_encode(['success' => false, 'message' => 'Vendor not found.']);
                    exit;
                }
                
                // Get vendor documents
                $stmt = $conn->prepare("SELECT * FROM vendor_documents WHERE vendor_id = ? ORDER BY uploaded_date DESC");
                $stmt->bind_param("i", $vendor_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $documents = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
                
                $conn->close();
                
                echo json_encode([
                    'success' => true,
                    'vendor' => $vendor,
                    'documents' => $documents
                ]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                exit;
            }
    }
}

// Get statistics
$conn = getDBConnection();

// Get vendor statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_applications,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN application_type = 'new' THEN 1 ELSE 0 END) as new_applications,
        SUM(CASE WHEN application_type = 'renewal' THEN 1 ELSE 0 END) as renewal_applications
    FROM vendors
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get recent applications
$recent_query = "
    SELECT v.*, u.email, u.full_name as user_name
    FROM vendors v
    JOIN users u ON v.user_id = u.user_id
    ORDER BY v.submitted_date DESC
    LIMIT 10
";
$recent_result = $conn->query($recent_query);
$recent_applications = [];
while ($row = $recent_result->fetch_assoc()) {
    $recent_applications[] = $row;
}

// Get admin profile
$profile_query = "SELECT * FROM admin_profiles WHERE admin_id = ?";
$profile_stmt = $conn->prepare($profile_query);
$profile_stmt->bind_param("i", $admin_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();
$admin_profile = $profile_result->fetch_assoc();
$profile_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Market Clearance Admin Panel</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f5f5f5;
  }
  .container {
    display: flex;
    min-height: 100vh;
  }
  .sidebar {
    width: 250px;
    background: #3f51b5;
    color: white;
    transition: all 0.3s;
  }
  .sidebar.collapsed {
    width: 0;
    overflow: hidden;
  }
  .sidebar-header {
    padding: 20px;
  }
  .sidebar-header h1 {
    font-size: 20px;
    margin-bottom: 5px;
  }
  .sidebar-header p {
    font-size: 12px;
    color: #95a5a6;
  }
  .nav-menu {
    margin-top: 20px;
  }
  .nav-item {
    padding: 15px 20px;
    cursor: pointer;
    transition: all 0.3s;
    border-left: 4px solid transparent;
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .nav-item:hover {
    background: #5c6bc0;
  }
  .nav-item.active {
    background: #5c6bc0;
    border-left-color: #ff9800;
  }
  .logout-item {
    background: #dc3545;
    border-left-color: #c82333;
    margin-top: 20px;
  }
  .logout-item:hover {
    background: #c82333;
    border-left-color: #bd2130;
  }
  .main-content {
    flex: 1;
    display: flex;
    flex-direction: column;
  }
  .header {
    background: white;
    padding: 15px 25px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .menu-toggle {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    padding: 8px;
    border-radius: 4px;
  }
  .menu-toggle:hover {
    background: #f0f0f0;
  }
  .user-info {
    display: flex;
    align-items: center;
    gap: 15px;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 5px;
    transition: background 0.3s;
  }
  .user-info:hover {
    background: #f0f0f0;
  }
  .user-avatar {
    width: 40px;
    height: 40px;
    background: #ff9800;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    overflow: hidden;
  }
  .content {
    padding: 25px;
    overflow-y: auto;
  }
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
  }
  .stat-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .stat-info h3 {
    color: #7f8c8d;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 10px;
  }
  .stat-info .value {
    font-size: 32px;
    font-weight: bold;
    margin-bottom: 5px;
  }
  .stat-info .change {
    color: #27ae60;
    font-size: 13px;
  }
  .stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: white;
  }
  .stat-icon.blue { background: #5c6bc0; }
  .stat-icon.yellow { background: #ff9800; }
  .stat-icon.green { background: #66bb6a; }
  .stat-icon.purple { background: #7e57c2; }
  .card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    padding: 25px;
    margin-bottom: 25px;
  }
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
  }
  .card-header h2 {
    font-size: 22px;
  }
  .search-filter {
    display: flex;
    gap: 10px;
  }
  .search-filter input,
  .search-filter select {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
  }
  table {
    width: 100%;
    border-collapse: collapse;
  }
  thead {
    background: #f8f9fa;
  }
  th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e9ecef;
  }
  th {
    font-weight: 600;
    color: #495057;
    font-size: 14px;
  }
  tbody tr:hover {
    background: #f8f9fa;
  }
  .badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
  }
  .badge.pending {
    background: #fff3cd;
    color: #856404;
  }
  .badge.approved {
    background: #d4edda;
    color: #155724;
  }
  .badge.rejected {
    background: #f8d7da;
    color: #721c24;
  }
  .badge.new {
    background: #d1ecf1;
    color: #0c5460;
  }
  .badge.renewal {
    background: #e2e3e5;
    color: #383d41;
  }
  .btn-group {
    display: flex;
    gap: 8px;
  }
  .btn-icon {
    background: none;
    border: none;
    cursor: pointer;
    padding: 6px 10px;
    border-radius: 4px;
    transition: all 0.3s;
  }
  .btn-icon:hover {
    background: #f0f0f0;
  }
  .btn-icon.view { color: #5c6bc0; }
  .btn-icon.approve { color: #66bb6a; }
  .btn-icon.reject { color: #ef5350; }
  .form-group {
    margin-bottom: 25px;
  }
  .form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
  }
  .form-group input[type="text"],
  .form-group input[type="password"] {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
  }
  .btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
  }
  .btn-primary { background: #5c6bc0; color: white; }
  .btn-primary:hover { background: #3f51b5; }
  .btn-success { background: #ff9800; color: white; }
  .btn-success:hover { background: #f57c00; }
  .btn-danger { background: #ef5350; color: white; }
  .btn-danger:hover { background: #e53935; }
  .btn-group-center {
    display: flex;
    gap: 10px;
    justify-content: center;
  }
  .save-button-container {
    margin-top: 25px;
    text-align: right;
  }
  .hidden { display: none; }
  input[type="file"] {
    display: none;
  }

  .modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0; top: 0;
    width: 100%; height: 100%;
    background-color: rgba(0,0,0,0.5);
    animation: fadeIn 0.3s;
  }
  .modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
  }
  @keyframes fadeIn {
    from { opacity: 0; } to { opacity: 1; }
  }
  .modal-content {
    background-color: white;
    padding: 30px;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    animation: slideIn 0.3s;
  }
  @keyframes slideIn {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }

  /* Vendor Modal Styles */
  .vendor-info {
    margin-bottom: 20px;
  }

  .info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
  }

  .info-item {
    display: flex;
    flex-direction: column;
  }

  .info-item label {
    font-weight: 600;
    color: #555;
    margin-bottom: 5px;
  }

  .info-item span {
    color: #333;
  }

  .documents-section {
    margin-bottom: 20px;
  }

  .documents-list {
    margin-top: 15px;
  }

  .document-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 10px;
  }

  .document-info {
    flex: 1;
  }

  .document-name {
    font-weight: 500;
    margin-bottom: 5px;
  }

  .document-meta {
    display: flex;
    gap: 15px;
    font-size: 0.9rem;
    color: #666;
  }

  .document-actions {
    display: flex;
    gap: 10px;
  }

  .action-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #e9ecef;
  }

  .action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 15px;
  }

  .btn-secondary {
    background: #6c757d;
    color: white;
    padding: 8px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    font-size: 0.9rem;
  }

  .btn-secondary:hover {
    background: #545b62;
  }

  .btn-info {
    background: #17a2b8;
    color: white;
    padding: 8px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    font-size: 0.9rem;
  }

  .btn-info:hover {
    background: #138496;
  }

  .no-documents {
    text-align: center;
    padding: 20px;
    color: #666;
    font-style: italic;
  }

  .preview-container {
    text-align: center;
    margin-bottom: 20px;
  }

  .preview-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem;
    background: #f8f9fa;
    border-radius: 10px;
    color: #6c757d;
  }

  .preview-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
  }
  .modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
  }
  .modal-header h2 {
    font-size: 24px;
    color: #2c3e50;
  }
  .close-modal {
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: #7f8c8d;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .close-modal:hover {
    color: #2c3e50;
  }
  .profile-photo-section {
    text-align: center;
    margin-bottom: 25px;
    padding-bottom: 25px;
    border-bottom: 1px solid #e9ecef;
  }
  .profile-photo-preview {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    margin: 0 auto 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    font-weight: bold;
    color: white;
    background: #ff9800;
    overflow: hidden;
  }
  .profile-photo-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
    display: none;
  }
  .alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
  }
  .alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
  }
  
  /* Media Management Styles */
  .media-section {
    margin-bottom: 30px;
    padding: 20px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f9f9f9;
  }
  
  .media-section h4 {
    color: #333;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  
  .media-upload-area {
    display: flex;
    gap: 20px;
    align-items: flex-start;
  }
  
  .current-media {
    flex: 1;
    text-align: center;
  }
  
  .current-media video,
  .current-media img {
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  }
  
  .media-info {
    margin-top: 10px;
    color: #666;
    font-size: 14px;
  }
  
  .upload-controls {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 200px;
  }
  
  .upload-controls button {
    width: 100%;
    padding: 10px;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s;
  }
  
  .upload-controls .btn-primary {
    background: #007bff;
    color: white;
  }
  
  .upload-controls .btn-primary:hover {
    background: #0056b3;
  }
  
  .upload-controls .btn-danger {
    background: #dc3545;
    color: white;
  }
  
  .upload-controls .btn-danger:hover {
    background: #c82333;
  }
  
  @media (max-width: 768px) {
    .media-upload-area {
      flex-direction: column;
    }
    
    .upload-controls {
      flex-direction: row;
      min-width: auto;
    }
  }
</style>
</head>
<body>
<div class="container">
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <h1>Market Clearance</h1>
      <p>Admin Panel</p>
    </div>
    <div class="nav-menu">
      <div class="nav-item active" onclick="showSection('dashboard')">
        <i class="fas fa-chart-line"></i>
        <span>Dashboard</span>
      </div>
      <div class="nav-item" onclick="showSection('vendors')">
        <i class="fas fa-users"></i>
        <span>Vendors</span>
      </div>
      <div class="nav-item" onclick="showSection('appearance')">
        <i class="fas fa-cog"></i>
        <span>Appearance</span>
      </div>
      <div class="nav-item logout-item" onclick="logout()">
        <i class="fas fa-sign-out-alt"></i>
        <span>Logout</span>
      </div>
    </div>
  </div>
  <div class="main-content">
    <div class="header">
      <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
      </button>
      <div class="user-info" onclick="openProfileModal()">
        <span id="adminName"><?php echo htmlspecialchars($admin_name); ?></span>
        <div class="user-avatar" id="headerAvatar"><?php echo strtoupper(substr($admin_name, 0, 1)); ?></div>
      </div>
    </div>
    <div class="content">
      <!-- Alert Messages -->
      <div id="alertContainer"></div>
      
      <!-- Dashboard Section -->
      <div id="dashboard-section" class="section">
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-info">
              <h3>Total Applications</h3>
              <div class="value"><?php echo $stats['total_applications']; ?></div>
              <div class="change">All time</div>
            </div>
            <div class="stat-icon blue">
              <i class="fas fa-file-alt"></i>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-info">
              <h3>Pending Review</h3>
              <div class="value"><?php echo $stats['pending_count']; ?></div>
              <div class="change">Needs attention</div>
            </div>
            <div class="stat-icon yellow">
              <i class="fas fa-clock"></i>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-info">
              <h3>Approved</h3>
              <div class="value"><?php echo $stats['approved_count']; ?></div>
              <div class="change">Active vendors</div>
            </div>
            <div class="stat-icon green">
              <i class="fas fa-check-circle"></i>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-info">
              <h3>Rejected</h3>
              <div class="value"><?php echo $stats['rejected_count']; ?></div>
              <div class="change">Not approved</div>
            </div>
            <div class="stat-icon purple">
              <i class="fas fa-times-circle"></i>
            </div>
          </div>
        </div>
        <!-- Recent Applications Table -->
        <div class="card">
          <div class="card-header">
            <h2>Recent Applications</h2>
          </div>
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Vendor</th>
                <th>Section</th>
                <th>Type</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent_applications as $app): ?>
              <tr>
                <td>#<?php echo $app['vendor_id']; ?></td>
                <td><?php echo htmlspecialchars($app['vendor_name']); ?></td>
                <td><?php echo htmlspecialchars($app['section']); ?></td>
                <td><span class="badge <?php echo $app['application_type']; ?>"><?php echo ucfirst($app['application_type']); ?></span></td>
                <td><?php echo date('Y-m-d', strtotime($app['submitted_date'])); ?></td>
                <td><span class="badge <?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                <td>
                  <div class="btn-group">
                    <button class="btn-icon view" onclick="viewVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-eye"></i></button>
                    <?php if ($app['status'] === 'pending'): ?>
                    <button class="btn-icon approve" onclick="approveVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-check-circle"></i></button>
                    <button class="btn-icon reject" onclick="rejectVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-times-circle"></i></button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Vendors Section -->
      <div id="vendors-section" class="section hidden">
        <div class="card">
          <div class="card-header">
            <h2>All Vendor Applications</h2>
            <div class="search-filter">
              <select id="statusFilter" onchange="filterVendors()">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
              </select>
              <input type="text" id="searchInput" placeholder="Search vendors..." onkeyup="filterVendors()" />
            </div>
          </div>
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Vendor Name</th>
                <th>Section</th>
                <th>Type</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="vendors-table">
              <?php foreach ($recent_applications as $app): ?>
              <tr data-status="<?php echo $app['status']; ?>" data-name="<?php echo strtolower($app['vendor_name']); ?>">
                <td>#<?php echo $app['vendor_id']; ?></td>
                <td><?php echo htmlspecialchars($app['vendor_name']); ?></td>
                <td><?php echo htmlspecialchars($app['section']); ?></td>
                <td><span class="badge <?php echo $app['application_type']; ?>"><?php echo ucfirst($app['application_type']); ?></span></td>
                <td><?php echo date('Y-m-d', strtotime($app['submitted_date'])); ?></td>
                <td><span class="badge <?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                <td>
                  <div class="btn-group">
                    <button class="btn-icon view" onclick="viewVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-eye"></i></button>
                    <?php if ($app['status'] === 'pending'): ?>
                    <button class="btn-icon approve" onclick="approveVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-check-circle"></i></button>
                    <button class="btn-icon reject" onclick="rejectVendor(<?php echo $app['vendor_id']; ?>)"><i class="fas fa-times-circle"></i></button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Appearance Section -->
      <div id="appearance-section" class="section hidden">
        <div class="card">
          <h2 style="margin-bottom: 25px;">Site Appearance</h2>
          
          <!-- Site Name -->
          <div class="form-group">
            <label>Site Name</label>
            <input type="text" id="siteName" value="<?php echo htmlspecialchars($admin_profile['site_name'] ?? 'Market Clearance Portal'); ?>" />
          </div>
          
          <!-- Media Management -->
          <div class="form-group">
            <h3 style="margin-bottom: 15px; color: #333;">Media Management</h3>
            
            <!-- Video Upload Section -->
            <div class="media-section">
              <h4><i class="fas fa-video"></i> Market Overview Video</h4>
              <div class="media-upload-area" id="videoUploadArea">
                <div class="current-media" id="currentVideo">
                  <video controls style="max-width: 300px; max-height: 200px;">
                    <source src="assets/videos/market_ad.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                  </video>
                  <p class="media-info">Current: market_ad.mp4</p>
                </div>
                <div class="upload-controls">
                  <input type="file" id="videoUpload" accept="video/*" style="display: none;" onchange="handleVideoUpload(this)">
                  <button type="button" class="btn btn-primary" onclick="document.getElementById('videoUpload').click()">
                    <i class="fas fa-upload"></i> Upload New Video
                  </button>
                  <button type="button" class="btn btn-danger" onclick="removeVideo()">
                    <i class="fas fa-trash"></i> Remove Video
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Image Upload Section -->
            <div class="media-section">
              <h4><i class="fas fa-image"></i> Market Price Image</h4>
              <div class="media-upload-area" id="imageUploadArea">
                <div class="current-media" id="currentImage">
                  <img src="assets/imgs/market.jpg" alt="Market Price" style="max-width: 300px; max-height: 200px; object-fit: cover;">
                  <p class="media-info">Current: market.jpg</p>
                </div>
                <div class="upload-controls">
                  <input type="file" id="imageUpload" accept="image/*" style="display: none;" onchange="handleImageUpload(this)">
                  <button type="button" class="btn btn-primary" onclick="document.getElementById('imageUpload').click()">
                    <i class="fas fa-upload"></i> Upload New Image
                  </button>
                  <button type="button" class="btn btn-danger" onclick="removeImage()">
                    <i class="fas fa-trash"></i> Remove Image
                  </button>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Save Button -->
          <div class="save-button-container">
            <button class="btn btn-success" onclick="saveSettings()">
              <i class="fas fa-save"></i> Save Changes
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Profile Modal -->
<div id="profileModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Edit Profile</h2>
      <button class="close-modal" onclick="closeProfileModal()">&times;</button>
    </div>
    <div class="profile-photo-section">
      <div class="profile-photo-preview" id="profilePhotoPreview" onclick="document.getElementById('profilePicInput').click()" style="cursor: pointer; position: relative;">
        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
        <div style="position: absolute; bottom: 5px; right: 5px; background: rgba(0,0,0,0.7); color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px;">
          <i class="fas fa-camera"></i>
        </div>
      </div>
      <input type="file" id="profilePicInput" accept="image/*" style="display: none;" onchange="previewProfilePic(this)" />
      <div style="text-align: center; margin-top: 10px;">
        <small style="color: #666;">Click avatar to change photo • JPG, PNG, GIF (Max 2MB)</small>
      </div>
    </div>
    <div class="form-group">
      <label>Admin Name</label>
      <input type="text" id="adminNameInput" value="<?php echo htmlspecialchars($admin_name); ?>" />
    </div>
    <div class="form-group">
      <label>Current Password</label>
      <input type="password" id="currentPassword" placeholder="Enter current password" />
    </div>
    <div class="form-group">
      <label>New Password</label>
      <input type="password" id="newPassword" placeholder="Enter new password" />
    </div>
    <div class="form-group">
      <label>Confirm New Password</label>
      <input type="password" id="confirmPassword" placeholder="Confirm new password" />
    </div>
    <div class="btn-group-center">
      <button class="btn btn-success" onclick="saveProfile()">
        <i class="fas fa-save"></i> Save Changes
      </button>
      <button class="btn btn-danger" onclick="closeProfileModal()">
        <i class="fas fa-times"></i> Cancel
      </button>
    </div>
  </div>
</div>

<!-- Vendor Details Modal -->
<div id="vendorModal" class="modal">
  <div class="modal-content" style="max-width: 800px;">
    <div class="modal-header">
      <h2>Vendor Application Details</h2>
      <button class="close-modal" onclick="closeVendorModal()">&times;</button>
    </div>
    <div id="vendorDetails">
      <!-- Vendor details will be loaded here -->
    </div>
  </div>
</div>

<!-- Approval/Rejection Modal -->
<div id="actionModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2 id="actionModalTitle">Action</h2>
      <button class="close-modal" onclick="closeActionModal()">&times;</button>
    </div>
    <div class="form-group">
      <label>Notes (Optional)</label>
      <textarea id="actionNotes" rows="4" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
    </div>
    <div class="btn-group-center">
      <button class="btn btn-success" id="confirmActionBtn" onclick="confirmAction()">
        <i class="fas fa-check"></i> Confirm
      </button>
      <button class="btn btn-danger" onclick="closeActionModal()">
        <i class="fas fa-times"></i> Cancel
      </button>
    </div>
  </div>
</div>

<script>
  let currentVendorId = null;
  let currentAction = null;

  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
  }

  function logout() {
    if (confirm('Are you sure you want to logout?')) {
      // Clear any pending requests
      fetch('logout.php', {
        method: 'POST'
      })
      .then(() => {
        // Redirect to login page
        window.location.href = 'adminlogin.php';
      })
      .catch(() => {
        // Even if logout request fails, redirect to login
        window.location.href = 'adminlogin.php';
      });
    }
  }

  function showSection(sectionName) {
    var sections = document.querySelectorAll('.section');
    sections.forEach(function(sec) {
      sec.classList.add('hidden');
    });
    document.getElementById(sectionName + '-section').classList.remove('hidden');

    var navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(function(item) {
      item.classList.remove('active');
    });
    // Set clicked nav item as active
    if (event && event.currentTarget) {
      event.currentTarget.classList.add('active');
    }
  }

  function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alertContainer');
    const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
    alertContainer.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;
    alertContainer.style.display = 'block';
    
    setTimeout(() => {
      alertContainer.style.display = 'none';
    }, 5000);
  }

  function openProfileModal() {
    document.getElementById('profileModal').classList.add('show');
  }

  function closeProfileModal() {
    document.getElementById('profileModal').classList.remove('show');
  }

  function saveProfile() {
    console.log('Save profile function called');
    
    const adminName = document.getElementById('adminNameInput').value;
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    console.log('Form data:', { adminName, currentPassword, newPassword, confirmPassword });

    // Basic validation
    if (!adminName.trim()) {
      alert('Please enter admin name');
      return;
    }

    if (newPassword && !currentPassword) {
      alert('Please enter current password to change password');
      return;
    }

    if (newPassword && newPassword !== confirmPassword) {
      alert('New passwords do not match');
      return;
    }

    if (newPassword && newPassword.length < 8) {
      alert('New password must be at least 8 characters long');
      return;
    }

    // Show loading
    const saveButton = document.querySelector('button[onclick="saveProfile()"]');
    if (saveButton) {
      saveButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
      saveButton.disabled = true;
    }

    // Create form data
    const formData = new FormData();
    formData.append('action', 'update_profile');
    formData.append('admin_name', adminName);
    formData.append('current_password', currentPassword);
    formData.append('new_password', newPassword);
    formData.append('confirm_password', confirmPassword);

    // Add profile picture if selected
    const profilePicInput = document.getElementById('profilePicInput');
    if (profilePicInput && profilePicInput.files[0]) {
      formData.append('profile_pic', profilePicInput.files[0]);
      console.log('Profile picture added to form data');
    }

    console.log('Sending request to adminpanel.php');

    // Send request
    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => {
      console.log('Response received:', response.status);
      return response.text();
    })
    .then(text => {
      console.log('Response text:', text);
      
      try {
        const data = JSON.parse(text);
        console.log('Parsed data:', data);
        
        if (data.success) {
          // Update admin name display
          const adminNameElement = document.getElementById('adminName');
          if (adminNameElement) {
            adminNameElement.textContent = adminName;
          }
          
          // Show success message
          alert('Profile updated successfully!');
          
          // Close modal
          closeProfileModal();
          
          // Clear password fields
          document.getElementById('currentPassword').value = '';
          document.getElementById('newPassword').value = '';
          document.getElementById('confirmPassword').value = '';
          
          // Clear profile picture input
          if (profilePicInput) {
            profilePicInput.value = '';
          }
          
          // Reset avatar
          const avatar = document.getElementById('profilePhotoPreview');
          if (avatar) {
            avatar.style.backgroundImage = '';
            avatar.innerHTML = adminName.charAt(0).toUpperCase();
          }
          
        } else {
          alert('Error: ' + data.message);
        }
      } catch (e) {
        console.error('JSON parse error:', e);
        console.error('Raw response:', text);
        alert('Server error: ' + text.substring(0, 200));
      }
    })
    .catch(error => {
      console.error('Fetch error:', error);
      alert('Network error: ' + error.message);
    })
    .finally(() => {
      // Restore button
      if (saveButton) {
        saveButton.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        saveButton.disabled = false;
      }
    });
  }

  function previewProfilePic(input) {
    if (input.files && input.files[0]) {
      const file = input.files[0];
      
      // Validate file size (2MB limit)
      if (file.size > 2 * 1024 * 1024) {
        showAlert('Profile picture must be less than 2MB', 'error');
        input.value = '';
        return;
      }
      
      // Validate file type
      if (!file.type.startsWith('image/')) {
        showAlert('Please select a valid image file', 'error');
        input.value = '';
        return;
      }
      
      // Show preview in avatar
      const reader = new FileReader();
      reader.onload = function(e) {
        const avatar = document.getElementById('profilePhotoPreview');
        avatar.style.backgroundImage = `url(${e.target.result})`;
        avatar.style.backgroundSize = 'cover';
        avatar.style.backgroundPosition = 'center';
        avatar.innerHTML = ''; // Remove the letter
      };
      reader.readAsDataURL(file);
      
      showAlert('Photo selected! Click Save Changes to upload.', 'success');
    }
  }

  function saveSettings() {
    const formData = new FormData();
    formData.append('action', 'save_settings');
    formData.append('site_name', document.getElementById('siteName').value);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showAlert(data.message);
      } else {
        showAlert(data.message, 'error');
      }
    })
    .catch(error => {
      showAlert('An error occurred while saving settings.', 'error');
    });
  }

  function handleVideoUpload(input) {
    if (input.files && input.files[0]) {
      const file = input.files[0];
      
      // Validate file size (50MB limit)
      if (file.size > 50 * 1024 * 1024) {
        alert('Video file must be less than 50MB');
        input.value = '';
        return;
      }
      
      // Validate file type
      if (!file.type.startsWith('video/')) {
        alert('Please select a valid video file');
        input.value = '';
        return;
      }
      
      uploadMedia('video', file);
    }
  }

  function handleImageUpload(input) {
    if (input.files && input.files[0]) {
      const file = input.files[0];
      
      // Validate file size (10MB limit)
      if (file.size > 10 * 1024 * 1024) {
        alert('Image file must be less than 10MB');
        input.value = '';
        return;
      }
      
      // Validate file type
      if (!file.type.startsWith('image/')) {
        alert('Please select a valid image file');
        input.value = '';
        return;
      }
      
      uploadMedia('image', file);
    }
  }

  function uploadMedia(mediaType, file) {
    const formData = new FormData();
    formData.append('action', 'upload_media');
    formData.append('media_type', mediaType);
    formData.append('media_file', file);
    formData.append('title', mediaType === 'video' ? 'Market Overview Video' : 'Market Price Image');
    formData.append('description', mediaType === 'video' ? 'Welcome video showcasing the Daet Public Market' : 'Latest market prices and information');

    // Show loading
    const button = document.querySelector(`#${mediaType}Upload`).nextElementSibling;
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
    button.disabled = true;

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert(data.message);
        // Update the display
        updateMediaDisplay(mediaType, data.file_path);
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      alert('Upload error: ' + error.message);
    })
    .finally(() => {
      // Restore button
      button.innerHTML = originalText;
      button.disabled = false;
    });
  }

  function updateMediaDisplay(mediaType, filePath) {
    const mediaContainer = document.getElementById(`current${mediaType.charAt(0).toUpperCase() + mediaType.slice(1)}`);
    
    if (mediaType === 'video') {
      mediaContainer.innerHTML = `
        <video controls style="max-width: 300px; max-height: 200px;">
          <source src="${filePath}" type="video/mp4">
          Your browser does not support the video tag.
        </video>
        <p class="media-info">Current: ${filePath.split('/').pop()}</p>
      `;
    } else {
      mediaContainer.innerHTML = `
        <img src="${filePath}" alt="Market Price" style="max-width: 300px; max-height: 200px; object-fit: cover;">
        <p class="media-info">Current: ${filePath.split('/').pop()}</p>
      `;
    }
  }

  function removeVideo() {
    if (confirm('Are you sure you want to remove the current video?')) {
      removeMedia('video');
    }
  }

  function removeImage() {
    if (confirm('Are you sure you want to remove the current image?')) {
      removeMedia('image');
    }
  }

  function removeMedia(mediaType) {
    const formData = new FormData();
    formData.append('action', 'remove_media');
    formData.append('media_type', mediaType);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert(data.message);
        // Update the display to show placeholder
        const mediaContainer = document.getElementById(`current${mediaType.charAt(0).toUpperCase() + mediaType.slice(1)}`);
        mediaContainer.innerHTML = `
          <div style="width: 300px; height: 200px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 8px;">
            <p style="color: #666;">No ${mediaType} uploaded</p>
          </div>
          <p class="media-info">No ${mediaType} available</p>
        `;
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      alert('Remove error: ' + error.message);
    });
  }

  function viewVendor(vendorId) {
    // Get vendor details via AJAX
    const formData = new FormData();
    formData.append('action', 'get_vendor_details');
    formData.append('vendor_id', vendorId);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showVendorModal(data.vendor, data.documents);
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      alert('Error loading vendor details: ' + error.message);
    });
  }

  function showVendorModal(vendor, documents) {
    let modalContent = `
      <div class="modal-header">
        <h2>Vendor Application Details</h2>
        <span class="close" onclick="closeVendorModal()">&times;</span>
      </div>
      <div class="modal-body">
        <div class="vendor-info">
          <h3>Application Information</h3>
          <div class="info-grid">
            <div class="info-item">
              <label>Application ID:</label>
              <span>#${vendor.vendor_id}</span>
            </div>
            <div class="info-item">
              <label>Vendor Name:</label>
              <span>${vendor.vendor_name}</span>
            </div>
            <div class="info-item">
              <label>User Name:</label>
              <span>${vendor.user_name}</span>
            </div>
            <div class="info-item">
              <label>Email:</label>
              <span>${vendor.email}</span>
            </div>
            <div class="info-item">
              <label>Section:</label>
              <span>${vendor.section}</span>
            </div>
            <div class="info-item">
              <label>Type:</label>
              <span class="badge ${vendor.application_type}">${vendor.application_type.charAt(0).toUpperCase() + vendor.application_type.slice(1)}</span>
            </div>
            <div class="info-item">
              <label>Status:</label>
              <span class="badge ${vendor.status}">${vendor.status.charAt(0).toUpperCase() + vendor.status.slice(1)}</span>
            </div>
            <div class="info-item">
              <label>Submitted:</label>
              <span>${new Date(vendor.submitted_date).toLocaleDateString()}</span>
            </div>
            ${vendor.reviewed_date ? `
            <div class="info-item">
              <label>Reviewed:</label>
              <span>${new Date(vendor.reviewed_date).toLocaleDateString()}</span>
            </div>
            ` : ''}
          </div>
        </div>
        
        ${documents.length > 0 ? `
        <div class="documents-section">
          <h3>Uploaded Documents</h3>
          <div class="documents-list">
            ${documents.map(doc => `
              <div class="document-item">
                <div class="document-info">
                  <div class="document-name">${doc.document_name}</div>
                  <div class="document-meta">
                    <span class="document-type">${doc.document_type}</span>
                    <span class="document-size">${formatFileSize(doc.file_size)}</span>
                    <span class="document-date">${new Date(doc.uploaded_date).toLocaleDateString()}</span>
                  </div>
                </div>
                <div class="document-actions">
                  <a href="${doc.document_path}" class="btn btn-primary" target="_blank">
                    <i class="fas fa-download"></i> Download
                  </a>
                  <a href="${doc.document_path}" class="btn btn-secondary" target="_blank">
                    <i class="fas fa-eye"></i> View
                  </a>
                  <button class="btn btn-info" onclick="previewDocument('${doc.document_path}', '${doc.document_type}', '${doc.document_name}')">
                    <i class="fas fa-search-plus"></i> Preview
                  </button>
                </div>
              </div>
            `).join('')}
          </div>
        </div>
        ` : '<div class="no-documents"><p>No documents uploaded.</p></div>'}
        
        ${vendor.admin_notes ? `
        <div class="admin-notes">
          <h3>Admin Notes</h3>
          <p>${vendor.admin_notes}</p>
        </div>
        ` : ''}
        
        ${vendor.status === 'pending' ? `
        <div class="action-section">
          <h3>Admin Actions</h3>
          <div class="action-buttons">
            <button class="btn btn-success" onclick="approveVendor(${vendor.vendor_id})">
              <i class="fas fa-check"></i> Approve
            </button>
            <button class="btn btn-danger" onclick="rejectVendor(${vendor.vendor_id})">
              <i class="fas fa-times"></i> Reject
            </button>
          </div>
        </div>
        ` : ''}
      </div>
    `;
    
    document.getElementById('vendorModalBody').innerHTML = modalContent;
    document.getElementById('vendorModal').style.display = 'block';
  }

  function closeVendorModal() {
    document.getElementById('vendorModal').style.display = 'none';
  }

  function approveVendor(vendorId) {
    const notes = prompt('Add approval notes (optional):');
    if (notes === null) return; // User cancelled
    
    const formData = new FormData();
    formData.append('action', 'approve_vendor');
    formData.append('vendor_id', vendorId);
    formData.append('notes', notes);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert(data.message);
        closeVendorModal();
        location.reload(); // Refresh to show updated status
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      alert('Error: ' + error.message);
    });
  }

  function rejectVendor(vendorId) {
    const notes = prompt('Add rejection reason (required):');
    if (!notes || notes.trim() === '') {
      alert('Rejection reason is required.');
      return;
    }
    
    const formData = new FormData();
    formData.append('action', 'reject_vendor');
    formData.append('vendor_id', vendorId);
    formData.append('notes', notes);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert(data.message);
        closeVendorModal();
        location.reload(); // Refresh to show updated status
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      alert('Error: ' + error.message);
    });
  }

  function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  }

  function previewDocument(filePath, fileType, fileName) {
    // Create preview modal
    let previewContent = `
      <div class="modal-header">
        <h2>Document Preview: ${fileName}</h2>
        <span class="close" onclick="closePreviewModal()">&times;</span>
      </div>
      <div class="modal-body">
        <div class="preview-container">
    `;
    
    // Show different content based on file type
    if (fileType.toLowerCase().includes('image')) {
      previewContent += `
        <img src="${filePath}" alt="${fileName}" style="max-width: 100%; max-height: 70vh; object-fit: contain;">
      `;
    } else if (fileType.toLowerCase().includes('pdf')) {
      previewContent += `
        <iframe src="${filePath}" width="100%" height="600px" style="border: none;"></iframe>
      `;
    } else if (fileType.toLowerCase().includes('video')) {
      previewContent += `
        <video controls style="max-width: 100%; max-height: 70vh;">
          <source src="${filePath}" type="${fileType}">
          Your browser does not support the video tag.
        </video>
      `;
    } else {
      previewContent += `
        <div class="preview-placeholder">
          <i class="fas fa-file-alt" style="font-size: 4rem; color: #6c757d; margin-bottom: 1rem;"></i>
          <h3>Preview Not Available</h3>
          <p>This file type cannot be previewed in the browser.</p>
          <a href="${filePath}" class="btn btn-primary" target="_blank">
            <i class="fas fa-download"></i> Download to View
          </a>
        </div>
      `;
    }
    
    previewContent += `
        </div>
        <div class="preview-actions" style="margin-top: 20px; text-align: center;">
          <a href="${filePath}" class="btn btn-primary" target="_blank">
            <i class="fas fa-download"></i> Download
          </a>
          <a href="${filePath}" class="btn btn-secondary" target="_blank">
            <i class="fas fa-external-link-alt"></i> Open in New Tab
          </a>
        </div>
      </div>
    `;
    
    // Create or update preview modal
    let previewModal = document.getElementById('previewModal');
    if (!previewModal) {
      previewModal = document.createElement('div');
      previewModal.id = 'previewModal';
      previewModal.className = 'modal';
      previewModal.style.display = 'none';
      document.body.appendChild(previewModal);
    }
    
    previewModal.innerHTML = `
      <div class="modal-content" style="max-width: 90%; max-height: 90vh; overflow-y: auto;">
        ${previewContent}
      </div>
    `;
    
    previewModal.style.display = 'block';
  }

  function closePreviewModal() {
    const previewModal = document.getElementById('previewModal');
    if (previewModal) {
      previewModal.style.display = 'none';
    }
  }

  function approveVendor(vendorId) {
    currentVendorId = vendorId;
    currentAction = 'approve';
    document.getElementById('actionModalTitle').textContent = 'Approve Vendor Application';
    document.getElementById('confirmActionBtn').innerHTML = '<i class="fas fa-check"></i> Approve';
    document.getElementById('actionModal').classList.add('show');
  }

  function rejectVendor(vendorId) {
    currentVendorId = vendorId;
    currentAction = 'reject';
    document.getElementById('actionModalTitle').textContent = 'Reject Vendor Application';
    document.getElementById('confirmActionBtn').innerHTML = '<i class="fas fa-times"></i> Reject';
    document.getElementById('actionModal').classList.add('show');
  }

  function closeActionModal() {
    document.getElementById('actionModal').classList.remove('show');
    document.getElementById('actionNotes').value = '';
    currentVendorId = null;
    currentAction = null;
  }

  function confirmAction() {
    const formData = new FormData();
    formData.append('action', currentAction === 'approve' ? 'approve_vendor' : 'reject_vendor');
    formData.append('vendor_id', currentVendorId);
    formData.append('notes', document.getElementById('actionNotes').value);

    fetch('adminpanel.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showAlert(data.message);
        closeActionModal();
        // Reload the page to update the data
        setTimeout(() => {
          location.reload();
        }, 1000);
      } else {
        showAlert(data.message, 'error');
      }
    })
    .catch(error => {
      showAlert('An error occurred while processing the request.', 'error');
    });
  }

  function filterVendors() {
    const statusFilter = document.getElementById('statusFilter').value;
    const searchInput = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#vendors-table tr');

    rows.forEach(row => {
      const status = row.getAttribute('data-status');
      const name = row.getAttribute('data-name');
      
      const statusMatch = !statusFilter || status === statusFilter;
      const nameMatch = !searchInput || name.includes(searchInput);
      
      if (statusMatch && nameMatch) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }

  function closeVendorModal() {
    document.getElementById('vendorModal').classList.remove('show');
  }
</script>

<!-- Vendor Details Modal -->
<div id="vendorModal" class="modal">
  <div class="modal-content" style="max-width: 900px;">
    <div id="vendorModalBody">
      <!-- Content will be loaded here -->
    </div>
  </div>
</div>
</body>
</html>