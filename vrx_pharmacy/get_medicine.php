<?php
/**
 * V-Rx Pharmacy POS System
 * Get Medicine Details API
 * Save as: get_medicine.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$medicine_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($medicine_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid medicine ID']);
    exit;
}

$sql = "SELECT * FROM medicines WHERE medicine_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $medicine_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $medicine = $result->fetch_assoc();
    echo json_encode(['success' => true, 'medicine' => $medicine]);
} else {
    echo json_encode(['success' => false, 'message' => 'Medicine not found']);
}

$stmt->close();
$conn->close();
?>