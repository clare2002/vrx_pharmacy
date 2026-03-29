<?php
/**
 * V-Rx Pharmacy POS System
 * Enhanced Database Configuration File
 * Save as: config.php
 */

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 in production
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pharmacy_pos');
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'V-Rx Pharmacy');
define('APP_VERSION', '1.0.0');
define('PLATFORM_FEE', 0.10);
define('CURRENCY_SYMBOL', '$');

// Security settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 3600); // 1 hour

// Create database connection
$conn = null;

function getDbConnection() {
    global $conn;
    
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($conn->connect_error) {
                error_log("Database connection failed: " . $conn->connect_error);
                die("Service temporarily unavailable. Please try again later.");
            }
            
            $conn->set_charset(DB_CHARSET);
            
        } catch (Exception $e) {
            error_log("Database exception: " . $e->getMessage());
            die("Service temporarily unavailable. Please try again later.");
        }
    }
    
    return $conn;
}

// Initialize connection
$conn = getDbConnection();

// Timezone setting
date_default_timezone_set('Asia/Manila');

// Session configuration with security
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    session_start();
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// Define upload paths
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MEDICINE_UPLOAD_PATH', UPLOAD_PATH . 'medicines/');
define('USER_UPLOAD_PATH', UPLOAD_PATH . 'users/');
define('UPLOAD_URL', 'uploads/');

// Create upload directories if they don't exist
$upload_dirs = [UPLOAD_PATH, MEDICINE_UPLOAD_PATH, USER_UPLOAD_PATH];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Helper function to sanitize input
function clean_input($data) {
    global $conn;
    if ($conn === null) {
        $conn = getDbConnection();
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $conn->real_escape_string($data);
}

// Helper function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Helper function to require login
function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

// Helper function to check user role
function check_role($allowed_roles = []) {
    if (!is_logged_in()) {
        return false;
    }
    
    if (empty($allowed_roles)) {
        return true;
    }
    
    return in_array($_SESSION['role'], $allowed_roles);
}

// Helper function to require specific role
function require_role($allowed_roles) {
    if (!check_role($allowed_roles)) {
        $_SESSION['error_message'] = 'Access denied. Insufficient permissions.';
        redirect('dashboard.php');
    }
}

// Helper function to redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Helper function to display messages
function show_message() {
    $output = '';
    
    if (isset($_SESSION['success_message'])) {
        $msg = htmlspecialchars($_SESSION['success_message'], ENT_QUOTES, 'UTF-8');
        $output .= '<div class="alert alert-success" role="alert">' . $msg . '</div>';
        unset($_SESSION['success_message']);
    }
    
    if (isset($_SESSION['error_message'])) {
        $msg = htmlspecialchars($_SESSION['error_message'], ENT_QUOTES, 'UTF-8');
        $output .= '<div class="alert alert-error" role="alert">' . $msg . '</div>';
        unset($_SESSION['error_message']);
    }
    
    return $output;
}

// CSRF Token functions
function generateCsrfToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function validateCsrfToken($token) {
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || empty($token) || $token !== $_SESSION[CSRF_TOKEN_NAME]) {
        return false;
    }
    return true;
}

// Helper function to upload image
function upload_image($file, $type = 'medicine') {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, WebP allowed'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File too large. Max 5MB allowed'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('img_', true) . '_' . time() . '.' . $extension;
    
    $upload_path = ($type === 'medicine') ? MEDICINE_UPLOAD_PATH : USER_UPLOAD_PATH;
    $destination = $upload_path . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Compress image if needed
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file. Please try again.'];
}

// Helper function to delete uploaded file
function delete_uploaded_file($filename, $type = 'medicine') {
    if (empty($filename)) {
        return false;
    }
    
    $upload_path = ($type === 'medicine') ? MEDICINE_UPLOAD_PATH : USER_UPLOAD_PATH;
    $filepath = $upload_path . $filename;
    
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    
    return false;
}

// Helper function to format currency
function format_currency($amount) {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

// Helper function to log activity
function log_activity($action, $details = '') {
    global $conn;
    if ($conn === null) {
        $conn = getDbConnection();
    }
    
    if (!is_logged_in()) {
        return;
    }
    
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issss", $user_id, $action, $details, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
    }
}

// JSON response helper
function json_response($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}
?>