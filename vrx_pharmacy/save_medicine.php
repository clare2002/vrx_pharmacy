<?php
/**
 * V-Rx Pharmacy POS System
 * Save Medicine (Add/Edit)
 * Save as: save_medicine.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $medicine_id = isset($_POST['medicine_id']) && !empty($_POST['medicine_id']) ? intval($_POST['medicine_id']) : 0;
    $medicine_name = clean_input($_POST['medicine_name']);
    $generic_name = clean_input($_POST['generic_name']);
    $category_id = intval($_POST['category_id']);
    $unit_type = clean_input($_POST['unit_type']);
    $description = clean_input($_POST['description']);
    $price = floatval($_POST['price']);
    $cost_price = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : 0;
    $stock_quantity = intval($_POST['stock_quantity']);
    $reorder_level = intval($_POST['reorder_level']);
    $dosage = clean_input($_POST['dosage']);
    $manufacturer = clean_input($_POST['manufacturer']);
    $barcode = clean_input($_POST['barcode']);
    
    try {
        if ($medicine_id > 0) {
            // Update existing medicine
            $sql = "UPDATE medicines SET 
                    medicine_name = ?,
                    generic_name = ?,
                    category_id = ?,
                    unit_type = ?,
                    description = ?,
                    price = ?,
                    cost_price = ?,
                    stock_quantity = ?,
                    reorder_level = ?,
                    dosage = ?,
                    manufacturer = ?,
                    barcode = ?
                    WHERE medicine_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssissddiisssi", 
                $medicine_name, $generic_name, $category_id, $unit_type, 
                $description, $price, $cost_price, $stock_quantity, 
                $reorder_level, $dosage, $manufacturer, $barcode, $medicine_id
            );
            
        } else {
            // Insert new medicine
            $sql = "INSERT INTO medicines 
                    (medicine_name, generic_name, category_id, unit_type, description, 
                     price, cost_price, stock_quantity, reorder_level, dosage, 
                     manufacturer, barcode, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssissddiisss", 
                $medicine_name, $generic_name, $category_id, $unit_type, 
                $description, $price, $cost_price, $stock_quantity, 
                $reorder_level, $dosage, $manufacturer, $barcode
            );
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = $medicine_id > 0 ? 'Medicine updated successfully!' : 'Medicine added successfully!';
            redirect('medicines.php');
        } else {
            throw new Exception($stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
        redirect('medicines.php');
    }
}

$conn->close();
redirect('medicines.php');
?>