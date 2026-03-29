<?php
/**
 * V-Rx Pharmacy POS System
 * Login Process Handler
 * Save as: login_process.php
 */

require_once 'config.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get and sanitize inputs
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        redirect('login.php?error=1');
    }
    
    // Query to check user
    $sql = "SELECT user_id, username, password, full_name, email, role, status 
            FROM users 
            WHERE username = ? AND status = 'active'
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            
            // Password is correct, create session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Update last login (optional - you can add this column to users table)
            // $update_sql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
            // $update_stmt = $conn->prepare($update_sql);
            // $update_stmt->bind_param("i", $user['user_id']);
            // $update_stmt->execute();
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                redirect('dashboard.php');
            } else {
                redirect('dashboard.php');
            }
            
        } else {
            // Invalid password
            redirect('login.php?error=1');
        }
        
    } else {
        // User not found
        redirect('login.php?error=1');
    }
    
    $stmt->close();
    
} else {
    // If accessed directly without POST
    redirect('login.php');
}

$conn->close();
?>