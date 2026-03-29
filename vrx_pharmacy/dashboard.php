<?php
require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'];

$waiting_sql = "SELECT wl.*, c.customer_name, c.phone 
                FROM waiting_list wl 
                JOIN customers c ON wl.customer_id = c.customer_id 
                WHERE wl.status = 'waiting' 
                ORDER BY wl.queue_number ASC 
                LIMIT 5";
$waiting_result = $conn->query($waiting_sql);

$category_filter = isset($_GET['category']) ? clean_input($_GET['category']) : 'All';
$search_query = isset($_GET['search']) ? clean_input($_GET['search']) : '';

$medicine_sql = "SELECT m.*, c.category_name 
                 FROM medicines m 
                 LEFT JOIN categories c ON m.category_id = c.category_id 
                 WHERE m.status = 'active'";

if ($category_filter !== 'All') {
    $medicine_sql .= " AND c.category_name = '$category_filter'";
}

if (!empty($search_query)) {
    $medicine_sql .= " AND (m.medicine_name LIKE '%$search_query%' OR m.generic_name LIKE '%$search_query%')";
}

$medicine_sql .= " ORDER BY m.medicine_name ASC LIMIT 12";
$medicines_result = $conn->query($medicine_sql);

$categories_sql = "SELECT * FROM categories ORDER BY category_name ASC";
$categories_result = $conn->query($categories_sql);

// Get quick stats
$today_sales_sql = "SELECT COUNT(*) as count, SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = CURDATE()";
$today_sales_result = $conn->query($today_sales_sql);
$today_sales = $today_sales_result->fetch_assoc();

$low_stock_sql = "SELECT COUNT(*) as count FROM medicines WHERE stock_quantity <= reorder_level AND stock_quantity > 0 AND status = 'active'";
$low_stock_result = $conn->query($low_stock_sql);
$low_stock_count = $low_stock_result->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V-Rx Pharmacy - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #d1fae5;
            --secondary: #64748b;
            --accent: #8b5cf6;
            --bg: #f8fafc;
            --card-bg: rgba(255, 255, 255, 0.95);
            --sidebar-bg: #f7f5ef;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
            --radius: 16px;
            --radius-lg: 24px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #f8fafc 50%, #f0fdf4 100%);
            color: var(--text-primary);
            min-height: 100vh;
            line-height: 1.6;
        }

        /* Glassmorphism Container */
        .app-container {
            display: flex;
            min-height: 100vh;
        }

        /* Modern Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 100;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 32px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            font-weight: 700;
            box-shadow: 0 8px 16px -4px rgba(16, 185, 129, 0.4);
        }

        .brand-text {
            color: #2e3a2f;
        }

        .brand-text h1 {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .brand-text span {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 500;
        }

        .sidebar-nav {
            flex: 1;
            padding: 24px 16px;
        }

        .nav-section {
            margin-bottom: 32px;
        }

        .nav-section-title {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            padding-left: 16px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            margin-bottom: 4px;
            border-radius: 12px;
            .nav-item 
            color: #2e3a2f;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 0;
            background: var(--primary);
            border-radius: 0 4px 4px 0;
            transition: height 0.3s;
        }

        .nav-item:hover {
    color: #4CAF50;
    background: #e3f2e1;
}
        .nav-item.active {
    color: #2e7d32;
    background: #d0e8d2;
}

        .nav-item.active::before {
            height: 24px;
        }

        .nav-item i {
            width: 24px;
            text-align: center;
            font-size: 18px;
        }

        .nav-badge {
            margin-left: auto;
            background: var(--primary);
            color: white;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .sidebar-footer {
            padding: 24px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            .nav-item:hover 
    color: #4CAF50;
    background: #e3f2e1;

            border-radius: 16px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .user-card:hover {
            background: rgba(255,255,255,0.1);
        }

        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
        }

        .user-info {
            flex: 1;
        }

        .user-info .name {
            color: white;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-info .role {
            color: #94a3b8;
            font-size: 12px;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 32px;
            max-width: calc(100% - 280px);
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        .page-title h2 {
            font-size: 32px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 4px;
            letter-spacing: -1px;
        }

        .page-title p {
            color: var(--text-secondary);
            font-size: 15px;
        }

        .search-box {
            position: relative;
            width: 360px;
        }

        .search-box input {
            width: 100%;
            padding: 14px 20px 14px 52px;
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            font-size: 15px;
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-light);
        }

        .search-box i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 18px;
        }

        .top-actions {
            display: flex;
            gap: 12px;
        }

        .icon-btn {
            width: 48px;
            height: 48px;
            border-radius: var(--radius);
            border: 2px solid var(--border);
            background: var(--card-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .icon-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .icon-btn .badge {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 20px;
            height: 20px;
            background: #ef4444;
            color: white;
            font-size: 11px;
            font-weight: 600;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 120px;
            height: 120px;
            background: radial-gradient(circle, var(--primary-light) 0%, transparent 70%);
            opacity: 0.5;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            position: relative;
            z-index: 1;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: var(--primary-dark);
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1d4ed8;
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, #ffedd5 0%, #fed7aa 100%);
            color: #c2410c;
        }

        .stat-icon.red {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
        }

        .stat-trend {
            font-size: 13px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        .stat-value {
            font-size: 36px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 4px;
            position: relative;
            z-index: 1;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
            position: relative;
            z-index: 1;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 32px;
        }

        /* Section Cards */
        .section-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .section-header {
            padding: 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .btn-text {
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
        }

        .btn-text:hover {
            color: var(--primary-dark);
            gap: 10px;
        }

        /* Waiting List */
        .waiting-list {
            padding: 20px;
        }

        .waiting-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            background: #f8fafc;
            border-radius: var(--radius);
            margin-bottom: 12px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .waiting-item:hover {
            border-color: var(--primary-light);
            transform: translateX(4px);
        }

        .queue-num {
            width: 52px;
            height: 52px;
            background: white;
            border-radius: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-sm);
        }

        .queue-num .number {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
        }

        .queue-num .label {
            font-size: 10px;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-weight: 600;
        }

        .waiting-info {
            flex: 1;
        }

        .waiting-info h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .waiting-info p {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .waiting-status {
            padding: 8px 16px;
            background: var(--primary-light);
            color: var(--primary-dark);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Category Pills */
        .category-pills {
            display: flex;
            gap: 12px;
            padding: 20px 24px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .category-pills::-webkit-scrollbar {
            display: none;
        }

        .category-pill {
            padding: 10px 20px;
            border-radius: 30px;
            border: 2px solid var(--border);
            background: white;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s;
        }

        .category-pill:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .category-pill.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        /* Medicines Grid */
        .medicines-section {
            padding: 20px;
        }

        .medicines-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .medicine-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border);
            position: relative;
        }

        .medicine-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary);
        }

        .medicine-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 100%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .medicine-card:hover::before {
            opacity: 1;
        }

        .medicine-image {
            height: 160px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            position: relative;
            overflow: hidden;
        }

        .medicine-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .medicine-card:hover .medicine-image img {
            transform: scale(1.1);
        }

        .medicine-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 64px;
        }

        .medicine-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            backdrop-filter: blur(10px);
        }

        .badge-in {
            background: rgba(16, 185, 129, 0.9);
            color: white;
        }

        .badge-low {
            background: rgba(245, 158, 11, 0.9);
            color: white;
        }

        .badge-out {
            background: rgba(239, 68, 68, 0.9);
            color: white;
        }

        .quick-add {
            position: absolute;
            bottom: 12px;
            right: 12px;
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s;
            border: none;
            color: var(--primary);
            font-size: 18px;
        }

        .medicine-card:hover .quick-add {
            opacity: 1;
            transform: translateY(0);
        }

        .quick-add:hover {
            background: var(--primary);
            color: white;
        }

        .medicine-content {
            padding: 20px;
        }

        .medicine-name {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .medicine-desc {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 16px;
            height: 36px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .medicine-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .medicine-price {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary);
        }

        .medicine-stock {
            font-size: 12px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Cart Panel */
        .cart-panel {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.5);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            position: sticky;
            top: 32px;
        }

        .cart-header {
            padding: 24px;
            border-bottom: 1px solid var(--border);
        }

        .cart-header h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .customer-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            background: none;
            border: none;
        }

        .cart-items {
            padding: 20px;
            min-height: 200px;
            max-height: 400px;
            overflow-y: auto;
        }

        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .cart-empty i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.3;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            background: #f8fafc;
            border-radius: var(--radius);
            margin-bottom: 12px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-info h5 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .cart-item-info p {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .qty-control {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 2px solid var(--border);
            background: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .qty-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .qty-value {
            font-weight: 700;
            min-width: 24px;
            text-align: center;
        }

        .cart-item-price {
            font-weight: 700;
            color: var(--primary);
            font-size: 15px;
        }

        .cart-summary {
            padding: 24px;
            border-top: 1px solid var(--border);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 15px;
        }

        .summary-row.discount {
            color: var(--primary);
            font-weight: 500;
        }

        .summary-row.total {
            font-size: 20px;
            font-weight: 800;
            padding-top: 16px;
            border-top: 2px solid var(--border);
            margin-top: 16px;
        }

        .checkout-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        }

        .checkout-btn:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .clear-btn {
            width: 100%;
            padding: 12px;
            background: transparent;
            color: #ef4444;
            border: 2px solid #fee2e2;
            border-radius: var(--radius);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
            transition: all 0.3s;
            display: none;
        }

        .clear-btn:hover {
            background: #fee2e2;
        }

        /* Payment Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 480px;
            box-shadow: var(--shadow-xl);
            animation: modalSlide 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header {
            padding: 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 700;
        }

        .modal-close {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: none;
            background: #f1f5f9;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .modal-close:hover {
            background: #e2e8f0;
        }

        .modal-body {
            padding: 24px;
        }

        .payment-display {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 24px;
            border-radius: var(--radius);
            text-align: center;
            margin-bottom: 24px;
        }

        .payment-display .label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .payment-display .amount {
            font-size: 36px;
            font-weight: 800;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            padding: 16px;
            border: 2px solid var(--border);
            border-radius: var(--radius);
            font-size: 18px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .change-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: #f8fafc;
            border-radius: var(--radius);
            margin-bottom: 24px;
        }

        .change-display .label {
            font-size: 15px;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .change-display .value {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
        }

        /* Print Receipt */
        @media print {
            body * { visibility: hidden; }
            #receipt, #receipt * { visibility: visible; }
            #receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
            }
        }

        .receipt {
            display: none;
            font-family: 'Courier New', monospace;
            width: 80mm;
            padding: 10mm;
            background: white;
        }

        /* Responsive */
        @media (max-width: 1400px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            .cart-panel {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
                max-width: 100%;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .medicines-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <div class="brand-icon">℞</div>
                    <div class="brand-text">
                        <h1>V-Rx Pharmacy</h1>
                        <span>POS System v2.0</span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main Menu</div>
                    <a href="dashboard.php" class="nav-item active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="medicines.php" class="nav-item">
                        <i class="fas fa-pills"></i>
                        <span>Medicines</span>
                        <?php if ($low_stock_count > 0): ?>
                            <span class="nav-badge"><?php echo $low_stock_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="categories.php" class="nav-item">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                    <a href="history.php" class="nav-item">
                        <i class="fas fa-chart-line"></i>
                        <span>Sales History</span>
                    </a>
                    <a href="waitlist.php" class="nav-item">
                        <i class="fas fa-users"></i>
                        <span>Waiting List</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="customers.php" class="nav-item">
                        <i class="fas fa-user-friends"></i>
                        <span>Customers</span>
                    </a>
                    <a href="users.php" class="nav-item">
                        <i class="fas fa-user-cog"></i>
                        <span>Users</span>
                    </a>
                    <a href="settings.php" class="nav-item">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="user-card" onclick="location.href='logout.php'">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div class="user-info">
                        <div class="name"><?php echo htmlspecialchars($user_name); ?></div>
                        <div class="role"><?php echo htmlspecialchars($user_role); ?></div>
                    </div>
                    <i class="fas fa-sign-out-alt" style="color: #94a3b8;"></i>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h2>Dashboard</h2>
                    <p>Welcome back, here's what's happening today</p>
                </div>

                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search medicines..." value="<?php echo htmlspecialchars($search_query); ?>" onkeyup="if(event.key === 'Enter') searchMedicines(this.value)">
                </div>

                <div class="top-actions">
                    <button class="icon-btn" onclick="location.href='waitlist.php'">
                        <i class="fas fa-bell"></i>
                        <?php if ($waiting_result && $waiting_result->num_rows > 0): ?>
                            <span class="badge"><?php echo $waiting_result->num_rows; ?></span>
                        <?php endif; ?>
                    </button>
                    <button class="icon-btn" onclick="location.href='settings.php'">
                        <i class="fas fa-cog"></i>
                    </button>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon green">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <span class="stat-trend">+12%</span>
                    </div>
                    <div class="stat-value"><?php echo $today_sales['count'] ?? 0; ?></div>
                    <div class="stat-label">Today's Sales</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon blue">
                            <i class="fas fa-peso-sign"></i>
                        </div>
                        <span class="stat-trend">+8%</span>
                    </div>
                    <div class="stat-value">₱<?php echo number_format($today_sales['total'] ?? 0, 0); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon orange">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $low_stock_count; ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon red">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $waiting_result ? $waiting_result->num_rows : 0; ?></div>
                    <div class="stat-label">Waiting Customers</div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <div>
                    <!-- Waiting List -->
                    <div class="section-card" style="margin-bottom: 32px;">
                        <div class="section-header">
                            <h3><i class="fas fa-users" style="color: var(--primary); margin-right: 10px;"></i>Waiting List</h3>
                            <a href="waitlist.php" class="btn-text">View All <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <div class="waiting-list">
                            <?php 
                            $waiting_result->data_seek(0);
                            if ($waiting_result && $waiting_result->num_rows > 0): 
                                while($wait = $waiting_result->fetch_assoc()): 
                            ?>
                                <div class="waiting-item">
                                    <div class="queue-num">
                                        <div class="number"><?php echo $wait['queue_number']; ?></div>
                                        <div class="label">Queue</div>
                                    </div>
                                    <div class="waiting-info">
                                        <h4><?php echo htmlspecialchars($wait['customer_name']); ?></h4>
                                        <p><?php echo $wait['items_count']; ?> items • <?php echo $wait['phone'] ? htmlspecialchars($wait['phone']) : 'No phone'; ?></p>
                                    </div>
                                    <div class="waiting-status">Waiting</div>
                                </div>
                            <?php endwhile; else: ?>
                                <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                    <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
                                    <p>No customers waiting</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Medicines -->
                    <div class="section-card">
                        <div class="section-header">
                            <h3><i class="fas fa-pills" style="color: var(--primary); margin-right: 10px;"></i>Medicines</h3>
                            <a href="medicines.php" class="btn-text">Manage <i class="fas fa-arrow-right"></i></a>
                        </div>
                        
                        <!-- Categories -->
                        <div class="category-pills">
                            <button class="category-pill <?php echo $category_filter === 'All' ? 'active' : ''; ?>" onclick="filterCategory('All')">All</button>
                            <?php 
                            if ($categories_result && $categories_result->num_rows > 0):
                                while($cat = $categories_result->fetch_assoc()): 
                            ?>
                                <button class="category-pill <?php echo $category_filter === $cat['category_name'] ? 'active' : ''; ?>" onclick="filterCategory('<?php echo addslashes($cat['category_name']); ?>')">
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </button>
                            <?php endwhile; endif; ?>
                        </div>

                        <!-- Medicines Grid -->
                        <div class="medicines-section">
                            <div class="medicines-grid">
                                <?php if ($medicines_result && $medicines_result->num_rows > 0): ?>
                                    <?php while($med = $medicines_result->fetch_assoc()): 
                                        $stock_status = $med['stock_quantity'] == 0 ? 'out' : ($med['stock_quantity'] <= $med['reorder_level'] ? 'low' : 'in');
                                        $has_photo = !empty($med['photo']) && file_exists('uploads/medicines/' . $med['photo']);
                                        $emoji = '💊';
                                        switch($med['category_name']) {
                                            case 'Antibiotics': $emoji = '💉'; break;
                                            case 'First Aid': $emoji = '🩹'; break;
                                            case 'Vitamins': $emoji = '🍊'; break;
                                            case 'Pain Relief': $emoji = '💊'; break;
                                        }
                                    ?>
                                        <div class="medicine-card">
                                            <div class="medicine-image">
                                                <?php if ($has_photo): ?>
                                                    <img src="uploads/medicines/<?php echo htmlspecialchars($med['photo']); ?>" alt="<?php echo htmlspecialchars($med['medicine_name']); ?>">
                                                <?php else: ?>
                                                    <div class="medicine-placeholder"><?php echo $emoji; ?></div>
                                                <?php endif; ?>
                                                <div class="medicine-badge badge-<?php echo $stock_status; ?>">
                                                    <?php echo $stock_status === 'in' ? 'In Stock' : ($stock_status === 'low' ? 'Low Stock' : 'Out of Stock'); ?>
                                                </div>
                                                <button class="quick-add" onclick="addToCart(<?php echo $med['medicine_id']; ?>, '<?php echo addslashes($med['medicine_name']); ?>', <?php echo $med['price']; ?>, <?php echo $med['stock_quantity']; ?>)" <?php echo $med['stock_quantity'] <= 0 ? 'disabled style="opacity:0.5"' : ''; ?>>
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                            <div class="medicine-content">
                                                <div class="medicine-name"><?php echo htmlspecialchars($med['medicine_name']); ?></div>
                                                <div class="medicine-desc"><?php echo htmlspecialchars($med['description'] ?: $med['generic_name'] ?: 'No description'); ?></div>
                                                <div class="medicine-footer">
                                                    <div>
                                                        <div class="medicine-price">₱<?php echo number_format($med['price'], 2); ?></div>
                                                        <div class="medicine-stock"><?php echo $med['stock_quantity']; ?> units left</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: var(--text-secondary);">
                                        <i class="fas fa-search" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
                                        <p>No medicines found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cart Panel -->
                <div>
                    <div class="cart-panel">
                        <div class="cart-header">
                            <h3>Current Sale</h3>
                            <button class="customer-btn" onclick="alert('Customer feature coming soon!')">
                                <i class="fas fa-user-plus"></i>
                                <span>Attach Customer</span>
                            </button>
                        </div>

                        <div class="cart-items" id="cartItems">
                            <div class="cart-empty">
                                <i class="fas fa-shopping-basket"></i>
                                <p>Your cart is empty</p>
                                <p style="font-size: 13px; margin-top: 8px;">Click + on medicines to add</p>
                            </div>
                        </div>

                        <div class="cart-summary">
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span id="subtotal">₱0.00</span>
                            </div>
                            <div class="summary-row discount">
                                <span>Platform Fee</span>
                                <span>₱0.10</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span id="total">₱0.10</span>
                            </div>
                            <button class="checkout-btn" id="checkoutBtn" onclick="openPaymentModal()" disabled>
                                Complete Sale
                            </button>
                            <button class="clear-btn" id="clearBtn" onclick="clearCart()">
                                Clear Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Payment Modal -->
    <div class="modal-overlay" id="paymentModal">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-credit-card" style="margin-right: 10px;"></i>Payment</h3>
                <button class="modal-close" onclick="closePaymentModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="payment-display">
                    <div class="label">Total Amount</div>
                    <div class="amount" id="modalTotal">₱0.00</div>
                </div>

                <div class="input-group">
                    <label>Cash Received</label>
                    <input type="number" id="cashReceived" placeholder="0.00" step="0.01" onkeyup="calculateChange()">
                </div>

                <div class="change-display">
                    <span class="label">Change</span>
                    <span class="value" id="changeAmount">₱0.00</span>
                </div>

                <button class="checkout-btn" id="confirmBtn" onclick="processPayment()" disabled>
                    <i class="fas fa-check" style="margin-right: 8px;"></i>
                    Confirm Payment
                </button>
            </div>
        </div>
    </div>

    <!-- Receipt (Hidden) -->
    <div id="receipt" class="receipt">
        <!-- Receipt content for printing -->
    </div>

    <script>
        let cart = [];
        const platformFee = 0.10;

        function searchMedicines(query) {
            window.location.href = 'dashboard.php?search=' + encodeURIComponent(query);
        }

        function filterCategory(category) {
            window.location.href = 'dashboard.php?category=' + encodeURIComponent(category);
        }

        function addToCart(id, name, price, stock) {
            if (stock <= 0) {
                showNotification('Out of stock!', 'error');
                return;
            }

            const existing = cart.find(item => item.id === id);
            
            if (existing) {
                if (existing.quantity >= stock) {
                    showNotification('Maximum stock reached!', 'warning');
                    return;
                }
                existing.quantity++;
            } else {
                cart.push({ id, name, price, quantity: 1, stock });
            }
            
            updateCart();
            showNotification('Added to cart', 'success');
        }

        function updateQuantity(id, change) {
            const item = cart.find(item => item.id === id);
            if (!item) return;

            item.quantity += change;
            
            if (item.quantity <= 0) {
                cart = cart.filter(i => i.id !== id);
            } else if (item.quantity > item.stock) {
                item.quantity = item.stock;
                showNotification('Maximum stock reached!', 'warning');
            }
            
            updateCart();
        }

        function updateCart() {
            const container = document.getElementById('cartItems');
            const checkoutBtn = document.getElementById('checkoutBtn');
            const clearBtn = document.getElementById('clearBtn');
            
            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="cart-empty">
                        <i class="fas fa-shopping-basket"></i>
                        <p>Your cart is empty</p>
                        <p style="font-size: 13px; margin-top: 8px;">Click + on medicines to add</p>
                    </div>
                `;
                checkoutBtn.disabled = true;
                clearBtn.style.display = 'none';
            } else {
                container.innerHTML = cart.map(item => `
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <h5>${item.name}</h5>
                            <p>₱${item.price.toFixed(2)} each</p>
                        </div>
                        <div class="qty-control">
                            <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)">
                                <i class="fas fa-minus" style="font-size: 10px;"></i>
                            </button>
                            <span class="qty-value">${item.quantity}</span>
                            <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)" ${item.quantity >= item.stock ? 'disabled' : ''}>
                                <i class="fas fa-plus" style="font-size: 10px;"></i>
                            </button>
                        </div>
                        <div class="cart-item-price">₱${(item.price * item.quantity).toFixed(2)}</div>
                    </div>
                `).join('');
                
                checkoutBtn.disabled = false;
                clearBtn.style.display = 'block';
            }

            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            document.getElementById('subtotal').textContent = '₱' + subtotal.toFixed(2);
            document.getElementById('total').textContent = '₱' + (subtotal + platformFee).toFixed(2);
        }

        function clearCart() {
            if (confirm('Clear all items from cart?')) {
                cart = [];
                updateCart();
            }
        }

        function openPaymentModal() {
            if (cart.length === 0) return;
            
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const total = subtotal + platformFee;
            
            document.getElementById('modalTotal').textContent = '₱' + total.toFixed(2);
            document.getElementById('cashReceived').value = '';
            document.getElementById('changeAmount').textContent = '₱0.00';
            document.getElementById('confirmBtn').disabled = true;
            document.getElementById('paymentModal').classList.add('show');
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('show');
        }

        function calculateChange() {
            const total = parseFloat(document.getElementById('modalTotal').textContent.replace('₱', '').replace(',', ''));
            const cash = parseFloat(document.getElementById('cashReceived').value) || 0;
            const change = cash - total;
            
            document.getElementById('changeAmount').textContent = '₱' + Math.max(0, change).toFixed(2);
            document.getElementById('confirmBtn').disabled = cash < total;
        }

        async function processPayment() {
            const total = parseFloat(document.getElementById('modalTotal').textContent.replace('₱', '').replace(',', ''));
            const cash = parseFloat(document.getElementById('cashReceived').value) || 0;
            const change = cash - total;

            closePaymentModal();
            
            try {
                const response = await fetch('process_sale.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        cart: cart,
                        payment_method: 'cash',
                        cash_received: cash,
                        change: change
                    })
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Sale completed!', 'success');
                    cart = [];
                    updateCart();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showNotification(result.message, 'error');
                }
            } catch (error) {
                showNotification('Error processing sale', 'error');
            }
        }

        function showNotification(message, type) {
            // Simple notification - you can enhance this
            alert(message);
        }

        // Close modal on outside click
        document.getElementById('paymentModal').addEventListener('click', function(e) {
            if (e.target === this) closePaymentModal();
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>