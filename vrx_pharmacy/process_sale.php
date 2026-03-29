<?php
/**
 * V-Rx Pharmacy POS System
 * Process Sale Transaction
 * Save as: process_sale.php
 */

require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['cart']) || empty($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart data']);
    exit;
}

$cart = $data['cart'];
$customer_id = isset($data['customer_id']) ? intval($data['customer_id']) : null;
$payment_method = isset($data['payment_method']) ? clean_input($data['payment_method']) : 'cash';
$platform_fee = 0.10;

// Start transaction
$conn->begin_transaction();

try {
    // Calculate totals
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += ($item['price'] * $item['quantity']);
    }
    $total = $subtotal + $platform_fee;
    
    // Generate sale number
    $sale_number = 'SALE-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Insert sale record
    $sale_sql = "INSERT INTO sales (sale_number, customer_id, user_id, subtotal, platform_fee, total_amount, payment_method) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sale_sql);
    $stmt->bind_param("siiddds", $sale_number, $customer_id, $_SESSION['user_id'], $subtotal, $platform_fee, $total, $payment_method);
    $stmt->execute();
    $sale_id = $conn->insert_id;
    
    // Insert sale details and update stock
    $detail_sql = "INSERT INTO sale_details (sale_id, medicine_id, quantity, unit_price, total_price) 
                   VALUES (?, ?, ?, ?, ?)";
    $stmt_detail = $conn->prepare($detail_sql);
    
    $update_stock_sql = "UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE medicine_id = ?";
    $stmt_stock = $conn->prepare($update_stock_sql);
    
    foreach ($cart as $item) {
        $item_total = $item['price'] * $item['quantity'];
        
        // Insert sale detail
        $stmt_detail->bind_param("iiidd", $sale_id, $item['id'], $item['quantity'], $item['price'], $item_total);
        $stmt_detail->execute();
        
        // Update stock
        $stmt_stock->bind_param("ii", $item['quantity'], $item['id']);
        $stmt_stock->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Sale completed successfully',
        'sale_id' => $sale_id,
        'sale_number' => $sale_number,
        'total' => $total
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error processing sale: ' . $e->getMessage()
    ]);
}

$conn->close();
?>