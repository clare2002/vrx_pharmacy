<?php
/**
 * V-Rx Pharmacy POS System
 * Enhanced Medicines/Inventory Management with Photo Upload
 * Save as: medicines.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $name = trim($_POST['medicine_name'] ?? '');
            $generic = trim($_POST['generic_name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0);
            $price = floatval($_POST['price'] ?? 0);
            $stock = intval($_POST['stock_quantity'] ?? 0);
            $reorder = intval($_POST['reorder_level'] ?? 10);
            $description = trim($_POST['description'] ?? '');
            $photo_filename = null;
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_image($_FILES['photo'], 'medicine');
                if ($upload_result['success']) {
                    $photo_filename = $upload_result['filename'];
                }
            }
            
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Medicine name is required']);
                exit();
            }
            
            try {
                $stmt = $conn->prepare("INSERT INTO medicines (medicine_name, generic_name, category_id, price, stock_quantity, reorder_level, description, photo, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
                $stmt->bind_param("ssidiiss", $name, $generic, $category_id, $price, $stock, $reorder, $description, $photo_filename);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Medicine added successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit();
            
        case 'update':
            $id = intval($_POST['medicine_id'] ?? 0);
            $name = trim($_POST['medicine_name'] ?? '');
            $generic = trim($_POST['generic_name'] ?? '');
            $category_id = intval($_POST['category_id'] ?? 0);
            $price = floatval($_POST['price'] ?? 0);
            $stock = intval($_POST['stock_quantity'] ?? 0);
            $reorder = intval($_POST['reorder_level'] ?? 10);
            $description = trim($_POST['description'] ?? '');
            $photo_filename = null;
            $update_photo = false;
            
            // Handle photo upload
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_image($_FILES['photo'], 'medicine');
                if ($upload_result['success']) {
                    $photo_filename = $upload_result['filename'];
                    $update_photo = true;
                    
                    // Delete old photo if exists
                    $old_sql = "SELECT photo FROM medicines WHERE medicine_id = ?";
                    $old_stmt = $conn->prepare($old_sql);
                    $old_stmt->bind_param("i", $id);
                    $old_stmt->execute();
                    $old_result = $old_stmt->get_result()->fetch_assoc();
                    if ($old_result && !empty($old_result['photo'])) {
                        $old_path = MEDICINE_UPLOAD_PATH . $old_result['photo'];
                        if (file_exists($old_path)) {
                            unlink($old_path);
                        }
                    }
                }
            }
            
            if ($id <= 0 || empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Invalid data']);
                exit();
            }
            
            try {
                if ($update_photo) {
                    $stmt = $conn->prepare("UPDATE medicines SET medicine_name = ?, generic_name = ?, category_id = ?, price = ?, stock_quantity = ?, reorder_level = ?, description = ?, photo = ? WHERE medicine_id = ?");
                    $stmt->bind_param("ssidiissi", $name, $generic, $category_id, $price, $stock, $reorder, $description, $photo_filename, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE medicines SET medicine_name = ?, generic_name = ?, category_id = ?, price = ?, stock_quantity = ?, reorder_level = ?, description = ? WHERE medicine_id = ?");
                    $stmt->bind_param("ssidiisi", $name, $generic, $category_id, $price, $stock, $reorder, $description, $id);
                }
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Medicine updated successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit();
            
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
                exit();
            }
            
            try {
                // Delete photo if exists
                $photo_sql = "SELECT photo FROM medicines WHERE medicine_id = ?";
                $photo_stmt = $conn->prepare($photo_sql);
                $photo_stmt->bind_param("i", $id);
                $photo_stmt->execute();
                $photo_result = $photo_stmt->get_result()->fetch_assoc();
                if ($photo_result && !empty($photo_result['photo'])) {
                    $photo_path = MEDICINE_UPLOAD_PATH . $photo_result['photo'];
                    if (file_exists($photo_path)) {
                        unlink($photo_path);
                    }
                }
                
                $stmt = $conn->prepare("UPDATE medicines SET status = 'inactive' WHERE medicine_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Medicine deleted successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit();
            
        case 'bulk_delete':
            $ids = $_POST['ids'] ?? [];
            if (empty($ids)) {
                echo json_encode(['success' => false, 'message' => 'No items selected']);
                exit();
            }
            
            try {
                // Delete photos
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $photo_sql = "SELECT photo FROM medicines WHERE medicine_id IN ($placeholders)";
                $photo_stmt = $conn->prepare($photo_sql);
                $photo_stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
                $photo_stmt->execute();
                $photo_results = $photo_stmt->get_result();
                while ($row = $photo_results->fetch_assoc()) {
                    if (!empty($row['photo'])) {
                        $photo_path = MEDICINE_UPLOAD_PATH . $row['photo'];
                        if (file_exists($photo_path)) {
                            unlink($photo_path);
                        }
                    }
                }
                
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $conn->prepare("UPDATE medicines SET status = 'inactive' WHERE medicine_id IN ($placeholders)");
                $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => count($ids) . ' medicines deleted']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_medicines,
    COALESCE(SUM(stock_quantity), 0) as total_stock,
    SUM(CASE WHEN stock_quantity <= reorder_level AND stock_quantity > 0 THEN 1 ELSE 0 END) as low_stock,
    SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) as out_of_stock,
    COALESCE(SUM(stock_quantity * price), 0) as inventory_value
    FROM medicines 
    WHERE status = 'active'";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Get medicines with photos
$medicines_sql = "SELECT 
                    m.medicine_id,
                    m.medicine_name,
                    m.generic_name,
                    m.price,
                    m.stock_quantity,
                    m.reorder_level,
                    m.description,
                    m.status,
                    m.photo,
                    c.category_id,
                    c.category_name
                  FROM medicines m 
                  LEFT JOIN categories c ON m.category_id = c.category_id 
                  WHERE m.status = 'active' 
                  ORDER BY m.medicine_name ASC";
$medicines_result = $conn->query($medicines_sql);

if (!$medicines_result) {
    die("Error in medicines query: " . $conn->error);
}

// Get categories
$categories_sql = "SELECT category_id, category_name FROM categories ORDER BY category_name ASC";
$categories_result = $conn->query($categories_sql);

if (!$categories_result) {
    die("Error in categories query: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V-Rx Pharmacy - Inventory Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            color: #1f2937;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: #1f2937;
            color: white;
            padding: 24px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 24px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-sidebar {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon-small {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .logo-icon-small::before {
            content: "℞";
            color: white;
            font-weight: 700;
        }

        .logo-text-sidebar {
            font-size: 18px;
            font-weight: 700;
        }

        .sidebar-section {
            margin-top: 24px;
        }

        .sidebar-section-title {
            padding: 0 24px;
            font-size: 11px;
            font-weight: 600;
            color: #9ca3af;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: #d1d5db;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 14px;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border-left: 3px solid #10b981;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 24px;
        }

        /* Header */
        .header {
            background: white;
            padding: 24px 28px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
            color: #1f2937;
        }

        .header-left p {
            font-size: 14px;
            color: #6b7280;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Buttons */
        .btn {
            padding: 12px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
        }

        .btn-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-danger:hover {
            background: #fecaca;
        }

        /* User Profile */
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: #f9fafb;
            border-radius: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-info strong {
            display: block;
            font-size: 14px;
        }

        .user-info span {
            font-size: 12px;
            color: #6b7280;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            display: flex;
            flex-direction: column;
            gap: 12px;
            border-left: 4px solid #10b981;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, transparent 100%);
            border-radius: 0 20px 0 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .stat-card:nth-child(2) { border-left-color: #3b82f6; }
        .stat-card:nth-child(3) { border-left-color: #f59e0b; }
        .stat-card:nth-child(4) { border-left-color: #ef4444; }
        .stat-card:nth-child(5) { border-left-color: #8b5cf6; }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .stat-card:nth-child(5) .stat-icon {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .stat-label {
            font-size: 13px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
        }

        /* Filters */
        .filters-container {
            background: white;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            margin-bottom: 24px;
        }

        .filters-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        .filter-group input,
        .filter-group select {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 12px;
        }

        /* View Controls */
        .view-controls {
            background: white;
            padding: 16px 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .view-toggle {
            display: flex;
            gap: 8px;
        }

        .view-btn {
            padding: 8px 16px;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 600;
        }

        .view-btn.active {
            border-color: #10b981;
            background: #dcfce7;
            color: #059669;
        }

        .bulk-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .selection-count {
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
        }

        /* Grid View with Photos */
        .medicines-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .medicine-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .medicine-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            border-color: #10b981;
        }

        .medicine-card-header {
            height: 180px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            position: relative;
            overflow: hidden;
        }

        .medicine-card-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .medicine-card-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 64px;
        }

        .medicine-card-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-in-stock { background: #d1fae5; color: #065f46; }
        .badge-low-stock { background: #fef3c7; color: #92400e; }
        .badge-out-stock { background: #fee2e2; color: #991b1b; }

        .medicine-card-body {
            padding: 20px;
        }

        .medicine-card-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 4px;
            color: #1f2937;
        }

        .medicine-card-generic {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 12px;
        }

        .medicine-card-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 12px;
            background: #f9fafb;
            border-radius: 12px;
            margin-bottom: 16px;
        }

        .card-stat-item {
            text-align: center;
        }

        .card-stat-value {
            font-size: 20px;
            font-weight: 700;
            color: #10b981;
        }

        .card-stat-label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .medicine-card-actions {
            display: flex;
            gap: 8px;
        }

        .card-action-btn {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-edit-card {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-edit-card:hover { background: #bfdbfe; }

        .btn-delete-card {
            background: #fee2e2;
            color: #dc2626;
            width: 40px;
            flex: none;
        }

        .btn-delete-card:hover { background: #fecaca; }

        /* Table View */
        .table-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            display: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f9fafb;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        th {
            padding: 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .medicine-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .medicine-thumb {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            object-fit: cover;
            background: #e5e7eb;
        }

        .medicine-thumb-placeholder {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: #dcfce7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .medicine-details { flex: 1; }

        .medicine-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .medicine-generic {
            font-size: 12px;
            color: #6b7280;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-in-stock { background: #d1fae5; color: #065f46; }
        .status-low-stock { background: #fef3c7; color: #92400e; }
        .status-out-stock { background: #fee2e2; color: #991b1b; }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-edit {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-edit:hover { background: #bfdbfe; }

        .btn-delete {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-delete:hover { background: #fecaca; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: modalFadeIn 0.3s ease;
        }

        .modal.show {
            display: flex;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 24px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideUp 0.3s ease;
        }

        @keyframes modalSlideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            padding: 28px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 24px 24px 0 0;
        }

        .modal-header h2 {
            font-size: 24px;
            font-weight: 700;
        }

        .close-modal {
            width: 40px;
            height: 40px;
            border: none;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            cursor: pointer;
            font-size: 24px;
            color: white;
            transition: all 0.3s;
        }

        .close-modal:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 28px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group label .required {
            color: #ef4444;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-hint {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* Photo Upload */
        .photo-upload {
            border: 2px dashed #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .photo-upload:hover {
            border-color: #10b981;
            background: #f0fdf4;
        }

        .photo-upload.has-image {
            border-style: solid;
            border-color: #10b981;
            padding: 0;
            overflow: hidden;
        }

        .photo-upload input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-placeholder {
            color: #6b7280;
        }

        .upload-placeholder-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .upload-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .modal-footer {
            padding: 20px 28px;
            border-top: 2px solid #f3f4f6;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        /* Toast */
        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            display: none;
            align-items: center;
            gap: 12px;
            z-index: 2000;
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid #10b981;
        }

        .toast.error {
            border-left: 4px solid #ef4444;
        }

        .toast-icon {
            font-size: 24px;
        }

        .toast-message {
            font-size: 14px;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #9ca3af;
            grid-column: 1 / -1;
        }

        .empty-state-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .filters-row {
                grid-template-columns: 1fr;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .sidebar {
                display: none;
            }
            .stats-container {
                grid-template-columns: 1fr;
            }
            .medicines-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-sidebar">
                    <div class="logo-icon-small"></div>
                    <div class="logo-text-sidebar">V-Rx Pharmacy</div>
                </div>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Main Menu</div>
                <ul class="sidebar-menu">
                    <li><a href="dashboard.php">🏠 Home</a></li>
                    <li><a href="history.php">📊 History</a></li>
                    <li><a href="medicines.php" class="active">💊 Medicines</a></li>
                    <li><a href="categories.php">📋 Categories</a></li>
                    <li><a href="waitlist.php">👥 Waitlist</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">General</div>
                <ul class="sidebar-menu">
                    <li><a href="users.php">👤 Users</a></li>
                    <li><a href="customers.php">👥 Customers</a></li>
                    <li><a href="logout.php" style="color: #ef4444;">🚪 Logout</a></li>
                </ul>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <h1>Inventory Management</h1>
                    <p>Manage medicines and stock levels</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-primary" onclick="openAddModal()">+ Add Medicine</button>
                    <div class="user-profile">
                        <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                        <div class="user-info">
                            <strong><?php echo htmlspecialchars($user_name); ?></strong>
                            <span><?php echo htmlspecialchars($user_role); ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-label">Total Medicines</div>
                        <div class="stat-icon">💊</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_medicines']); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-label">Total Stock Units</div>
                        <div class="stat-icon">📦</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['total_stock']); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-label">Low Stock Items</div>
                        <div class="stat-icon">⚠️</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['low_stock']); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-label">Out of Stock</div>
                        <div class="stat-icon">❌</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($stats['out_of_stock']); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-label">Inventory Value</div>
                        <div class="stat-icon">💰</div>
                    </div>
                    <div class="stat-value">₱<?php echo number_format($stats['inventory_value'], 2); ?></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-container">
                <div class="filters-row">
                    <div class="filter-group">
                        <label>Search</label>
                        <input type="text" id="searchInput" placeholder="Medicine name, generic, barcode">
                    </div>
                    <div class="filter-group">
                        <label>Category</label>
                        <select id="categoryFilter">
                            <option value="0">All Categories</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while($cat = $categories_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['category_id']; ?>">
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Stock Status</label>
                        <select id="stockFilter">
                            <option value="all">All Stock</option>
                            <option value="in">In Stock</option>
                            <option value="low">Low Stock</option>
                            <option value="out">Out of Stock</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="applyFilters()">🔍 Apply Filters</button>
                    <button class="btn btn-secondary" onclick="clearFilters()">Clear</button>
                </div>
            </div>

            <!-- View Controls -->
            <div class="view-controls">
                <div class="bulk-actions">
                    <span class="selection-count" id="selectionCount" style="display:none;">0 selected</span>
                    <button class="btn btn-danger" id="bulkDeleteBtn" style="display:none;" onclick="bulkDelete()">
                        🗑️ Delete Selected
                    </button>
                </div>
                <div class="view-toggle">
                    <button class="view-btn active" id="gridViewBtn" onclick="switchView('grid')">📱 Grid</button>
                    <button class="view-btn" id="tableViewBtn" onclick="switchView('table')">📋 Table</button>
                </div>
            </div>

            <!-- Medicines Grid View -->
            <div class="medicines-grid" id="gridView">
                <?php if ($medicines_result && $medicines_result->num_rows > 0): ?>
                    <?php while($med = $medicines_result->fetch_assoc()): 
                        $stock_class = $med['stock_quantity'] == 0 ? 'out' : ($med['stock_quantity'] <= $med['reorder_level'] ? 'low' : 'in');
                        $status_class = 'badge-' . $stock_class . '-stock';
                        $status_text = $med['stock_quantity'] == 0 ? 'Out of Stock' : ($med['stock_quantity'] <= $med['reorder_level'] ? 'Low Stock' : 'In Stock');
                        $has_photo = !empty($med['photo']) && file_exists('uploads/medicines/' . $med['photo']);
                    ?>
                        <div class="medicine-card">
                            <div class="medicine-card-header">
                                <?php if ($has_photo): ?>
                                    <img src="uploads/medicines/<?php echo htmlspecialchars($med['photo']); ?>" alt="" class="medicine-card-photo">
                                <?php else: ?>
                                    <div class="medicine-card-placeholder">💊</div>
                                <?php endif; ?>
                                <div class="medicine-card-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></div>
                            </div>
                            <div class="medicine-card-body">
                                <div class="medicine-card-name"><?php echo htmlspecialchars($med['medicine_name']); ?></div>
                                <div class="medicine-card-generic"><?php echo htmlspecialchars($med['generic_name'] ?: 'No generic name'); ?></div>
                                <div class="medicine-card-stats">
                                    <div class="card-stat-item">
                                        <div class="card-stat-value"><?php echo number_format($med['stock_quantity']); ?></div>
                                        <div class="card-stat-label">Stock</div>
                                    </div>
                                    <div class="card-stat-item">
                                        <div class="card-stat-value">₱<?php echo number_format($med['price'], 2); ?></div>
                                        <div class="card-stat-label">Price</div>
                                    </div>
                                </div>
                                <div class="medicine-card-actions">
                                    <button class="card-action-btn btn-edit-card" onclick='editMedicine(<?php echo json_encode($med); ?>)'>✏️ Edit</button>
                                    <button class="card-action-btn btn-delete-card" onclick="deleteMedicine(<?php echo $med['medicine_id']; ?>, '<?php echo addslashes($med['medicine_name']); ?>')">🗑️</button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">💊</div>
                        <h3>No Medicines Found</h3>
                        <p>Start by adding your first medicine</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Medicines Table View -->
            <div class="table-container" id="tableView">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onchange="toggleSelectAll()"></th>
                            <th>MEDICINE</th>
                            <th>CATEGORY</th>
                            <th>PRICE</th>
                            <th>STOCK</th>
                            <th>STATUS</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php 
                        $medicines_result->data_seek(0);
                        if ($medicines_result && $medicines_result->num_rows > 0): 
                        ?>
                            <?php while($med = $medicines_result->fetch_assoc()): 
                                $stock_class = $med['stock_quantity'] == 0 ? 'out' : ($med['stock_quantity'] <= $med['reorder_level'] ? 'low' : 'in');
                                $status_class = 'status-' . $stock_class . '-stock';
                                $status_text = $med['stock_quantity'] == 0 ? 'Out of Stock' : ($med['stock_quantity'] <= $med['reorder_level'] ? 'Low Stock' : 'In Stock');
                                $has_photo = !empty($med['photo']) && file_exists('uploads/medicines/' . $med['photo']);
                            ?>
                                <tr>
                                    <td><input type="checkbox" class="select-item" value="<?php echo $med['medicine_id']; ?>" onchange="updateSelection()"></td>
                                    <td>
                                        <div class="medicine-info">
                                            <?php if ($has_photo): ?>
                                                <img src="uploads/medicines/<?php echo htmlspecialchars($med['photo']); ?>" alt="" class="medicine-thumb">
                                            <?php else: ?>
                                                <div class="medicine-thumb-placeholder">💊</div>
                                            <?php endif; ?>
                                            <div class="medicine-details">
                                                <div class="medicine-name"><?php echo htmlspecialchars($med['medicine_name']); ?></div>
                                                <div class="medicine-generic"><?php echo htmlspecialchars($med['generic_name'] ?: 'No generic name'); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($med['category_name'] ?: 'Uncategorized'); ?></td>
                                    <td><strong>₱<?php echo number_format($med['price'], 2); ?></strong></td>
                                    <td><?php echo number_format($med['stock_quantity']); ?></td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn btn-edit" onclick='editMedicine(<?php echo json_encode($med); ?>)'>✏️ Edit</button>
                                            <button class="action-btn btn-delete" onclick="deleteMedicine(<?php echo $med['medicine_id']; ?>, '<?php echo addslashes($med['medicine_name']); ?>')">🗑️ Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">💊</div>
                                        <h3>No Medicines Found</h3>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Add/Edit Medicine Modal -->
    <div class="modal" id="medicineModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Medicine</h2>
                <button class="close-modal" onclick="closeModal()">×</button>
            </div>
            <form id="medicineForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="medicine_id" name="medicine_id">
                    
                    <!-- Photo Upload -->
                    <div class="form-group full-width">
                        <label>Medicine Photo</label>
                        <div class="photo-upload" id="photoUpload" onclick="document.getElementById('photoInput').click()">
                            <input type="file" id="photoInput" name="photo" accept="image/*" onchange="previewPhoto(this)">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <div class="upload-placeholder-icon">📷</div>
                                <div>Click to upload photo</div>
                                <div class="form-hint">JPG, PNG, GIF up to 5MB</div>
                            </div>
                            <img id="photoPreview" class="upload-preview" style="display: none;">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Medicine Name <span class="required">*</span></label>
                            <input type="text" id="medicine_name" name="medicine_name" placeholder="Enter medicine name" required>
                        </div>
                        <div class="form-group">
                            <label>Generic Name</label>
                            <input type="text" id="generic_name" name="generic_name" placeholder="Enter generic name">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php 
                                $categories_result->data_seek(0);
                                while($cat = $categories_result->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $cat['category_id']; ?>">
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Price <span class="required">*</span></label>
                            <input type="number" id="price" name="price" step="0.01" placeholder="0.00" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Stock Quantity <span class="required">*</span></label>
                            <input type="number" id="stock_quantity" name="stock_quantity" placeholder="0" required>
                            <div class="form-hint">Current available quantity</div>
                        </div>
                        <div class="form-group">
                            <label>Reorder Level <span class="required">*</span></label>
                            <input type="number" id="reorder_level" name="reorder_level" value="10" required>
                            <div class="form-hint">Minimum stock before alert</div>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea id="description" name="description" placeholder="Enter medicine description"></textarea>
                        <div class="form-hint">Brief description of the medicine and its uses</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveMedicine()">💾 Save Medicine</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-icon" id="toastIcon"></div>
        <div class="toast-message" id="toastMessage"></div>
    </div>

    <script>
        let selectedMedicines = [];
        let currentPhoto = null;

        function switchView(view) {
            if (view === 'grid') {
                document.getElementById('gridView').style.display = 'grid';
                document.getElementById('tableView').style.display = 'none';
                document.getElementById('gridViewBtn').classList.add('active');
                document.getElementById('tableViewBtn').classList.remove('active');
            } else {
                document.getElementById('gridView').style.display = 'none';
                document.getElementById('tableView').style.display = 'block';
                document.getElementById('gridViewBtn').classList.remove('active');
                document.getElementById('tableViewBtn').classList.add('active');
            }
        }

        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            const category = document.getElementById('categoryFilter').value;
            const status = document.getElementById('stockFilter').value;
            
            let url = 'medicines.php?';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (category != '0') url += 'category=' + category + '&';
            if (status != 'all') url += 'status=' + status;
            
            window.location.href = url;
        }

        function clearFilters() {
            window.location.href = 'medicines.php';
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.select-item');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
            });
            
            updateSelection();
        }

        function updateSelection() {
            selectedMedicines = Array.from(document.querySelectorAll('.select-item:checked')).map(cb => cb.value);
            const count = selectedMedicines.length;
            
            const selectionCount = document.getElementById('selectionCount');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            
            if (count > 0) {
                selectionCount.style.display = 'block';
                bulkDeleteBtn.style.display = 'block';
                selectionCount.textContent = count + ' selected';
            } else {
                selectionCount.style.display = 'none';
                bulkDeleteBtn.style.display = 'none';
            }
        }

        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const preview = document.getElementById('photoPreview');
                    const placeholder = document.getElementById('uploadPlaceholder');
                    const uploadDiv = document.getElementById('photoUpload');
                    
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                    uploadDiv.classList.add('has-image');
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Medicine';
            document.getElementById('medicine_id').value = '';
            document.getElementById('medicineForm').reset();
            
            // Reset photo
            document.getElementById('photoPreview').style.display = 'none';
            document.getElementById('uploadPlaceholder').style.display = 'block';
            document.getElementById('photoUpload').classList.remove('has-image');
            currentPhoto = null;
            
            document.getElementById('medicineModal').classList.add('show');
        }

        function editMedicine(medicine) {
            document.getElementById('modalTitle').textContent = 'Edit Medicine';
            document.getElementById('medicine_id').value = medicine.medicine_id;
            document.getElementById('medicine_name').value = medicine.medicine_name;
            document.getElementById('generic_name').value = medicine.generic_name || '';
            document.getElementById('category_id').value = medicine.category_id || '';
            document.getElementById('price').value = medicine.price || 0;
            document.getElementById('stock_quantity').value = medicine.stock_quantity || 0;
            document.getElementById('reorder_level').value = medicine.reorder_level || 10;
            document.getElementById('description').value = medicine.description || '';
            
            // Handle photo
            const preview = document.getElementById('photoPreview');
            const placeholder = document.getElementById('uploadPlaceholder');
            const uploadDiv = document.getElementById('photoUpload');
            
            if (medicine.photo) {
                preview.src = 'uploads/medicines/' + medicine.photo;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                uploadDiv.classList.add('has-image');
                currentPhoto = medicine.photo;
            } else {
                preview.style.display = 'none';
                placeholder.style.display = 'block';
                uploadDiv.classList.remove('has-image');
                currentPhoto = null;
            }
            
            document.getElementById('medicineModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('medicineModal').classList.remove('show');
        }

        function saveMedicine() {
            const name = document.getElementById('medicine_name').value.trim();
            const category = document.getElementById('category_id').value;
            
            if (!name || !category) {
                showToast('error', '❌', 'Please fill in all required fields');
                return;
            }
            
            const id = document.getElementById('medicine_id').value;
            const formData = new FormData(document.getElementById('medicineForm'));
            formData.append('action', id ? 'update' : 'add');
            
            fetch('medicines.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('success', '✅', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('error', '❌', data.message);
                }
            })
            .catch(error => {
                showToast('error', '❌', 'An error occurred');
                console.error('Error:', error);
            });
        }

        function deleteMedicine(id, name) {
            if (!confirm(`Delete "${name}"?\n\nThis action cannot be undone.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            
            fetch('medicines.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('success', '✅', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('error', '❌', data.message);
                }
            });
        }

        function bulkDelete() {
            if (selectedMedicines.length === 0) return;
            
            if (!confirm(`Delete ${selectedMedicines.length} selected medicines?`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'bulk_delete');
            selectedMedicines.forEach(id => formData.append('ids[]', id));
            
            fetch('medicines.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('success', '✅', data.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('error', '❌', data.message);
                }
            });
        }

        function showToast(type, icon, message) {
            const toast = document.getElementById('toast');
            const toastIcon = document.getElementById('toastIcon');
            const toastMessage = document.getElementById('toastMessage');
            
            toast.className = `toast ${type} show`;
            toastIcon.textContent = icon;
            toastMessage.textContent = message;
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Close modal on outside click
        document.getElementById('medicineModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>