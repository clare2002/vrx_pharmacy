<?php
/**
 * V-Rx Pharmacy POS System
 * Categories Management
 * Save as: categories.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $name = trim($_POST['category_name'] ?? '');
            $icon = trim($_POST['category_icon'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['category_status'] ?? 'active';
            
            if (empty($name) || empty($icon)) {
                echo json_encode(['success' => false, 'message' => 'Name and icon are required']);
                exit();
            }
            
            try {
                $stmt = $conn->prepare("INSERT INTO categories (category_name, icon, description, status, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssss", $name, $icon, $description, $status);
                $stmt->execute();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Category added successfully',
                    'category_id' => $conn->insert_id
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();
            
        case 'update':
            $id = intval($_POST['category_id'] ?? 0);
            $name = trim($_POST['category_name'] ?? '');
            $icon = trim($_POST['category_icon'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['category_status'] ?? 'active';
            
            if ($id <= 0 || empty($name) || empty($icon)) {
                echo json_encode(['success' => false, 'message' => 'Invalid data']);
                exit();
            }
            
            try {
                $stmt = $conn->prepare("UPDATE categories SET category_name = ?, icon = ?, description = ?, status = ?, updated_at = NOW() WHERE category_id = ?");
                $stmt->bind_param("ssssi", $name, $icon, $description, $status, $id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();
            
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid category ID']);
                exit();
            }
            
            try {
                // Check if category has medicines
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM medicines WHERE category_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                
                if ($result['count'] > 0) {
                    echo json_encode(['success' => false, 'message' => 'Cannot delete category with existing medicines. Please reassign or remove medicines first.']);
                    exit();
                }
                
                $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                
                echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Get all categories with statistics
$categories_sql = "SELECT c.*, 
                   COUNT(m.medicine_id) as medicine_count,
                   SUM(CASE WHEN m.stock_quantity <= m.reorder_level THEN 1 ELSE 0 END) as low_stock_count,
                   SUM(m.stock_quantity * m.price) as total_value,
                   SUM(m.stock_quantity) as total_stock
                   FROM categories c
                   LEFT JOIN medicines m ON c.category_id = m.category_id AND m.status = 'active'
                   GROUP BY c.category_id
                   ORDER BY c.category_name ASC";
$categories_result = $conn->query($categories_sql);

// Get category statistics
$count_sql = "SELECT COUNT(*) as total FROM categories";
$count_result = $conn->query($count_sql);
$total_categories = $count_result->fetch_assoc()['total'];

$medicines_sql = "SELECT COUNT(*) as total FROM medicines WHERE status = 'active'";
$medicines_result = $conn->query($medicines_sql);
$total_medicines = $medicines_result->fetch_assoc()['total'];

$value_sql = "SELECT SUM(stock_quantity * price) as total FROM medicines WHERE status = 'active'";
$value_result = $conn->query($value_sql);
$total_value = $value_result->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V-Rx Pharmacy - Categories Management</title>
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

        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 24px;
        }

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
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            display: flex;
            align-items: center;
            gap: 20px;
            border-left: 4px solid #10b981;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .stat-card:nth-child(2) {
            border-left-color: #3b82f6;
        }

        .stat-card:nth-child(3) {
            border-left-color: #8b5cf6;
        }

        .stat-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .stat-info h2 {
            font-size: 36px;
            font-weight: 700;
            color: #1f2937;
        }

        .stat-info p {
            font-size: 14px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* Search and Actions Bar */
        .actions-bar {
            background: white;
            padding: 20px 24px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            margin-bottom: 24px;
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .search-box::before {
            content: "🔍";
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
        }

        .view-toggle {
            display: flex;
            gap: 8px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .category-card {
            background: white;
            padding: 0;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .category-card:hover {
            border-color: #10b981;
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(16, 185, 129, 0.2);
        }

        .category-header-banner {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .category-icon-large {
            font-size: 48px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .low-stock-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255, 255, 255, 0.95);
            color: #d97706;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .low-stock-badge.alert {
            background: #fee2e2;
            color: #dc2626;
        }

        .category-body {
            padding: 24px;
        }

        .category-name {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .category-medicine-count {
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 12px;
        }

        .category-description {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 16px;
            min-height: 42px;
            line-height: 1.5;
        }

        .category-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 16px;
            padding: 16px;
            background: #f9fafb;
            border-radius: 12px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 700;
            color: #10b981;
        }

        .stat-label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            margin-top: 4px;
            font-weight: 600;
        }

        .btn-view-medicines {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 12px;
            transition: all 0.3s;
        }

        .btn-view-medicines:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
        }

        .category-actions {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 10px 16px;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .btn-edit {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-edit:hover {
            background: #bfdbfe;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-delete:hover {
            background: #fecaca;
            transform: translateY(-2px);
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

        /* Modal Styles */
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

        @keyframes modalFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal.show {
            display: flex;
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

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group label .required {
            color: #ef4444;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .char-counter {
            font-size: 12px;
            color: #9ca3af;
            text-align: right;
            margin-top: 6px;
        }

        .icon-picker {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
            margin-top: 12px;
        }

        .icon-option {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .icon-emoji {
            font-size: 32px;
        }

        .icon-name {
            font-size: 10px;
            color: #6b7280;
            font-weight: 600;
            text-align: center;
        }

        .icon-option:hover {
            border-color: #10b981;
            transform: translateY(-4px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .icon-option.selected {
            border-color: #10b981;
            background: #dcfce7;
        }

        .icon-option.selected .icon-name {
            color: #059669;
        }

        .status-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .toggle-switch {
            position: relative;
            width: 56px;
            height: 30px;
            background: #e5e7eb;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .toggle-switch.active {
            background: #10b981;
        }

        .toggle-slider {
            position: absolute;
            width: 26px;
            height: 26px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .toggle-switch.active .toggle-slider {
            left: 28px;
        }

        .toggle-label {
            font-size: 14px;
            font-weight: 600;
            color: #6b7280;
        }

        .toggle-switch.active + .toggle-label {
            color: #10b981;
        }

        .form-hint {
            font-size: 12px;
            color: #6b7280;
            margin-top: 6px;
        }

        .error-message {
            color: #ef4444;
            font-size: 12px;
            margin-top: 6px;
            display: none;
        }

        .form-group.error input,
        .form-group.error textarea {
            border-color: #ef4444;
        }

        .form-group.error .error-message {
            display: block;
        }

        .modal-footer {
            padding: 20px 28px;
            border-top: 2px solid #f3f4f6;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        /* Toast Notification */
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

        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }

            .sidebar {
                display: none;
            }

            .categories-grid {
                grid-template-columns: 1fr;
            }

            .actions-bar {
                flex-direction: column;
            }

            .search-box {
                width: 100%;
            }

            .icon-picker {
                grid-template-columns: repeat(4, 1fr);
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
                    <li><a href="medicines.php">📦 Medicines</a></li>
                    <li><a href="categories.php" class="active">📋 Categories</a></li>
                    <li><a href="waitlist.php">👥 Waitlist</a></li>
                </ul>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-title">General</div>
                <ul class="sidebar-menu">
                    <li><a href="users.php">👤 Users</a></li>
                    <li><a href="customers.php">👥 Customers</a></li>
                    <li><a href="vouchers.php">🎟️ Vouchers</a></li>
                    <li><a href="prescriptions.php">📋 Prescriptions</a></li>
                    <li><a href="settings.php">⚙️ Settings</a></li>
                    <li><a href="logout.php" style="color: #ef4444;">🚪 Logout</a></li>
                </ul>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <h1>Categories Management</h1>
                    <p>Organize and manage medicine categories efficiently</p>
                </div>
                <div class="header-right">
                    <button class="btn btn-primary" onclick="openAddModal()">+ Add Category</button>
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
                    <div class="stat-icon">📋</div>
                    <div class="stat-info">
                        <h2><?php echo $total_categories; ?></h2>
                        <p>Total Categories</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💊</div>
                    <div class="stat-info">
                        <h2><?php echo $total_medicines; ?></h2>
                        <p>Total Medicines</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <h2>₱<?php echo number_format($total_value, 0); ?></h2>
                        <p>Total Stock Value</p>
                    </div>
                </div>
            </div>

            <!-- Actions Bar -->
            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search categories...">
                </div>
                <div class="view-toggle">
                    <button class="btn btn-secondary" id="toggleViewBtn" onclick="toggleView()">
                        📋 List View
                    </button>
                </div>
            </div>

            <!-- Categories Grid -->
            <div class="categories-grid" id="categoriesGrid">
                <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                    <?php while($cat = $categories_result->fetch_assoc()): 
                        $has_low_stock = $cat['low_stock_count'] > 0;
                        $icon = $cat['icon'] ?? '💊';
                    ?>
                        <div class="category-card" data-name="<?php echo strtolower($cat['category_name']); ?>">
                            <div class="category-header-banner">
                                <?php if ($has_low_stock): ?>
                                    <div class="low-stock-badge <?php echo $cat['low_stock_count'] >= 3 ? 'alert' : ''; ?>">
                                        ⚠️ <?php echo $cat['low_stock_count']; ?> Low Stock
                                    </div>
                                <?php endif; ?>
                                <div class="category-icon-large"><?php echo $icon; ?></div>
                            </div>
                            
                            <div class="category-body">
                                <div class="category-name"><?php echo htmlspecialchars($cat['category_name']); ?></div>
                                <div class="category-medicine-count">
                                    <?php echo $cat['medicine_count']; ?> medicine<?php echo $cat['medicine_count'] != 1 ? 's' : ''; ?>
                                </div>
                                <div class="category-description">
                                    <?php echo htmlspecialchars($cat['description'] ?: 'No description available'); ?>
                                </div>
                                
                                <div class="category-stats">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo number_format($cat['total_stock'] ?? 0); ?></div>
                                        <div class="stat-label">Total Units</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-value">₱<?php echo number_format($cat['total_value'] ?? 0, 0); ?></div>
                                        <div class="stat-label">Stock Value</div>
                                    </div>
                                </div>
                                
                                <button class="btn-view-medicines" onclick="window.location.href='medicines.php?category=<?php echo urlencode($cat['category_name']); ?>'">
                                    📦 View Medicines
                                </button>
                                
                                <div class="category-actions">
                                    <button class="action-btn btn-edit" onclick="editCategory(<?php echo $cat['category_id']; ?>, '<?php echo addslashes($cat['category_name']); ?>', '<?php echo addslashes($icon); ?>', '<?php echo addslashes($cat['description'] ?? ''); ?>', '<?php echo $cat['status'] ?? 'active'; ?>')">
                                        ✏️ Edit
                                    </button>
                                    <button class="action-btn btn-delete" onclick="deleteCategory(<?php echo $cat['category_id']; ?>, '<?php echo addslashes($cat['category_name']); ?>')">
                                        🗑️ Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3 style="font-size: 20px; color: #6b7280; margin-bottom: 8px;">No Categories Found</h3>
                        <p>Start by adding your first category</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add/Edit Category Modal -->
    <div class="modal" id="categoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Category</h2>
                <button class="close-modal" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="category_id">
                <input type="hidden" id="category_icon" value="💊">
                <input type="hidden" id="category_status" value="active">
                
                <div class="form-group">
                    <label>Category Icon <span class="required">*</span></label>
                    <div class="form-hint">Select an icon that represents this category</div>
                    <div class="icon-picker">
                        <?php
                        $icons_data = [
                            ['💊', 'Pill'], ['💉', 'Syringe'], ['🩹', 'Bandage'], ['🧴', 'Lotion'],
                            ['🩺', 'Medical'], ['🧪', 'Lab/Test'], ['🌡️', 'Fever'], ['⚕️', 'Healthcare'],
                            ['🏥', 'Hospital'], ['🩸', 'Blood'], ['❤️', 'Heart'], ['🦷', 'Dental'],
                            ['👁️', 'Eye'], ['🍊', 'Vitamins'], ['🍼', 'Baby'], ['🌸', 'Feminine'],
                            ['🧠', 'Mental'], ['😴', 'Sleep'], ['🦴', 'Bone'], ['🫀', 'Cardiac']
                        ];
                        foreach ($icons_data as $i => $icon_item):
                        ?>
                            <div class="icon-option <?php echo $i === 0 ? 'selected' : ''; ?>" onclick="selectIcon(this, '<?php echo $icon_item[0]; ?>')">
                                <div class="icon-emoji"><?php echo $icon_item[0]; ?></div>
                                <div class="icon-name"><?php echo $icon_item[1]; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group" id="nameGroup">
                    <label>Category Name <span class="required">*</span></label>
                    <input type="text" id="category_name" required maxlength="50" placeholder="Enter category name" onkeyup="validateName()">
                    <div class="char-counter"><span id="nameCounter">0</span>/50</div>
                    <div class="error-message" id="nameError">Category name is required (3-50 characters)</div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="description" placeholder="Enter category description" maxlength="200" onkeyup="updateCounter()"></textarea>
                    <div class="char-counter"><span id="descCounter">0</span>/200</div>
                    <div class="form-hint">Brief description of this medicine category</div>
                </div>
                
                <div class="form-group">
                    <label>Category Status</label>
                    <div class="status-toggle">
                        <div class="toggle-switch active" id="statusToggle" onclick="toggleStatus()">
                            <div class="toggle-slider"></div>
                        </div>
                        <span class="toggle-label" id="statusLabel">Active</span>
                    </div>
                    <div class="form-hint">Inactive categories won't appear in medicine forms</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCategory()">Save Category</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-icon" id="toastIcon"></div>
        <div class="toast-message" id="toastMessage"></div>
    </div>

    <script>
        let viewMode = 'grid';
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.category-card');
            
            cards.forEach(card => {
                const name = card.dataset.name;
                if (name.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Toggle view mode
        function toggleView() {
            const grid = document.getElementById('categoriesGrid');
            const btn = document.getElementById('toggleViewBtn');
            
            if (viewMode === 'grid') {
                grid.style.gridTemplateColumns = '1fr';
                btn.innerHTML = '📱 Grid View';
                viewMode = 'list';
            } else {
                grid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(320px, 1fr))';
                btn.innerHTML = '📋 List View';
                viewMode = 'grid';
            }
        }
        
        // Character counters
        function validateName() {
            const name = document.getElementById('category_name');
            const counter = document.getElementById('nameCounter');
            const group = document.getElementById('nameGroup');
            
            counter.textContent = name.value.length;
            
            if (name.value.length < 3 || name.value.length > 50) {
                group.classList.add('error');
            } else {
                group.classList.remove('error');
            }
        }
        
        function updateCounter() {
            const desc = document.getElementById('description');
            const counter = document.getElementById('descCounter');
            counter.textContent = desc.value.length;
        }
        
        // Icon selection
        function selectIcon(element, icon) {
            document.querySelectorAll('.icon-option').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('category_icon').value = icon;
        }
        
        // Status toggle
        function toggleStatus() {
            const toggle = document.getElementById('statusToggle');
            const label = document.getElementById('statusLabel');
            const input = document.getElementById('category_status');
            
            toggle.classList.toggle('active');
            
            if (toggle.classList.contains('active')) {
                label.textContent = 'Active';
                input.value = 'active';
            } else {
                label.textContent = 'Inactive';
                input.value = 'inactive';
            }
        }
        
        // Modal functions
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Category';
            document.getElementById('category_id').value = '';
            document.getElementById('category_name').value = '';
            document.getElementById('description').value = '';
            document.getElementById('category_icon').value = '💊';
            document.getElementById('category_status').value = 'active';
            document.getElementById('nameCounter').textContent = '0';
            document.getElementById('descCounter').textContent = '0';
            document.getElementById('statusToggle').classList.add('active');
            document.getElementById('statusLabel').textContent = 'Active';
            document.getElementById('nameGroup').classList.remove('error');
            
            document.querySelectorAll('.icon-option').forEach((el, i) => {
                el.classList.remove('selected');
                if (i === 0) el.classList.add('selected');
            });
            
            document.getElementById('categoryModal').classList.add('show');
        }
        
        function editCategory(id, name, icon, description, status) {
            document.getElementById('modalTitle').textContent = 'Edit Category';
            document.getElementById('category_id').value = id;
            document.getElementById('category_name').value = name;
            document.getElementById('description').value = description || '';
            document.getElementById('category_icon').value = icon;
            document.getElementById('category_status').value = status;
            document.getElementById('nameCounter').textContent = name.length;
            document.getElementById('descCounter').textContent = (description || '').length;
            
            const toggle = document.getElementById('statusToggle');
            const label = document.getElementById('statusLabel');
            if (status === 'active') {
                toggle.classList.add('active');
                label.textContent = 'Active';
            } else {
                toggle.classList.remove('active');
                label.textContent = 'Inactive';
            }
            
            document.querySelectorAll('.icon-option').forEach(el => {
                el.classList.remove('selected');
                if (el.querySelector('.icon-emoji').textContent.trim() === icon) {
                    el.classList.add('selected');
                }
            });
            
            document.getElementById('categoryModal').classList.add('show');
        }
        
        function closeModal() {
            document.getElementById('categoryModal').classList.remove('show');
        }
        
        function saveCategory() {
            const id = document.getElementById('category_id').value;
            const name = document.getElementById('category_name').value.trim();
            const icon = document.getElementById('category_icon').value;
            const description = document.getElementById('description').value.trim();
            const status = document.getElementById('category_status').value;
            
            if (!name || name.length < 3 || name.length > 50) {
                document.getElementById('nameGroup').classList.add('error');
                showToast('error', '❌', 'Category name must be between 3 and 50 characters');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', id ? 'update' : 'add');
            formData.append('category_name', name);
            formData.append('category_icon', icon);
            formData.append('description', description);
            formData.append('category_status', status);
            if (id) formData.append('category_id', id);
            
            fetch('categories.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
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
                showToast('error', '❌', 'An error occurred. Please try again.');
                console.error('Error:', error);
            });
        }
        
        function deleteCategory(id, name) {
            if (!confirm(`Delete "${name}"?\n\nNote: You can only delete categories with no medicines.`)) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            
            fetch('categories.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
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
                showToast('error', '❌', 'An error occurred. Please try again.');
                console.error('Error:', error);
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
        document.getElementById('categoryModal').addEventListener('click', function(e) {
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