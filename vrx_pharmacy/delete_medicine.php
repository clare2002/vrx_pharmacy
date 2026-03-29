<?php
/**
 * V-Rx Pharmacy POS System
 * Delete Medicine
 * Save as: delete_medicine.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$medicine_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($medicine_id > 0) {
    // Soft delete - set status to inactive
    $sql = "UPDATE medicines SET status = 'inactive' WHERE medicine_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $medicine_id);
    
    if ($stmt->execute()) {
        redirect('medicines.php?deleted=1');
    } else {
        redirect('medicines.php?error=1');
    }
    
    $stmt->close();
}

$conn->close();
redirect('medicines.php');
?>