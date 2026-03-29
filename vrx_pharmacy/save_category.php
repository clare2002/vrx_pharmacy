<?php
/**
 * V-Rx Pharmacy POS System
 * Save Category (Add/Edit)
 * Save as: save_category.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $category_id = isset($_POST['category_id']) && !empty($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $category_name = clean_input($_POST['category_name']);
    $description = clean_input($_POST['description']);
    $icon = isset($_POST['category_icon']) ? clean_input($_POST['category_icon']) : '💊';
    $status = isset($_POST['category_status']) ? clean_input($_POST['category_status']) : 'active';
    
    // Validate category name length
    if (strlen($category_name) < 3 || strlen($category_name) > 50) {
        redirect('categories.php?error=invalid_name');
    }
    
    try {
        if ($category_id > 0) {
            // Update existing category
            // Note: We're not storing icon/status in database yet
            // These would require adding columns to the categories table
            $sql = "UPDATE categories SET 
                    category_name = ?,
                    description = ?
                    WHERE category_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $category_name, $description, $category_id);
            
        } else {
            // Insert new category
            $sql = "INSERT INTO categories (category_name, description) 
                    VALUES (?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $category_name, $description);
        }
        
        if ($stmt->execute()) {
            redirect('categories.php?success=1');
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        redirect('categories.php?error=1');
    }
}

$conn->close();
redirect('categories.php');
?>