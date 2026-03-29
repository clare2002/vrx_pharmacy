<?php
/**
 * V-Rx Pharmacy POS System
 * Get Sale Details API
 * Save as: get_sale_details.php
 */

require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get sale ID from request
$sale_id = isset($_GET['sale_id']) ? intval($_GET['sale_id']) : 0;

if ($sale_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid sale ID']);
    exit;
}

// Get sale information
$sale_sql = "SELECT s.*, c.customer_name, c.phone, c.email, u.full_name as cashier_name
             FROM sales s
             LEFT JOIN customers c ON s.customer_id = c.customer_id
             LEFT JOIN users u ON s.user_id = u.user_id
             WHERE s.sale_id = ?";

$stmt = $conn->prepare($sale_sql);
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$sale_result = $stmt->get_result();

if ($sale_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Sale not found']);
    exit;
}

$sale = $sale_result->fetch_assoc();

// Get sale items
$items_sql = "SELECT sd.*, m.medicine_name, m.generic_name, m.unit_type
              FROM sale_details sd
              JOIN medicines m ON sd.medicine_id = m.medicine_id
              WHERE sd.sale_id = ?
              ORDER BY sd.detail_id ASC";

$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $sale_id);
$stmt_items->execute();
$items_result = $stmt_items->get_result();

$items = [];
while ($item = $items_result->fetch_assoc()) {
    $items[] = $item;
}

// Return JSON response
echo json_encode([
    'success' => true,
    'sale' => $sale,
    'items' => $items
]);

$stmt->close();
$stmt_items->close();
$conn->close();
?>