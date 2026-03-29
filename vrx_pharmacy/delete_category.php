<?php
/**
 * V-Rx Pharmacy POS System
 * Delete Category
 * Save as: delete_category.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($category_id > 0) {
    // Delete category
    $sql = "DELETE FROM categories WHERE category_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    
    if ($stmt->execute()) {
        redirect('categories.php?deleted=1');
    } else {
        redirect('categories.php?error=1');
    }
    
    $stmt->close();
}

$conn->close();
redirect('categories.php');
?>