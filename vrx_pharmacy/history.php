<?php
/**
 * V-Rx Pharmacy POS System
 * Sales History Page
 * Save as: history.php
 */

require_once 'config.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['role'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 15;
$offset = ($page - 1) * $records_per_page;

// Filters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? clean_input($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? clean_input($_GET['date_to']) : '';
$payment_method = isset($_GET['payment_method']) ? clean_input($_GET['payment_method']) : '';

// Build query
$where_conditions = [];
$where_conditions[] = "1=1";

if (!empty($search)) {
    $where_conditions[] = "(s.sale_number LIKE '%$search%' OR c.customer_name LIKE '%$search%' OR u.full_name LIKE '%$search%')";
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(s.sale_date) >= '$date_from'";
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(s.sale_date) <= '$date_to'";
}

if (!empty($payment_method)) {
    $where_conditions[] = "s.payment_method = '$payment_method'";
}

$where_sql = implode(' AND ', $where_conditions);

// Get total records
$count_sql = "SELECT COUNT(*) as total FROM sales s 
              LEFT JOIN customers c ON s.customer_id = c.customer_id
              LEFT JOIN users u ON s.user_id = u.user_id
              WHERE $where_sql";
$count_result = $conn->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get sales data
$sales_sql = "SELECT s.*, c.customer_name, u.full_name as cashier_name
              FROM sales s
              LEFT JOIN customers c ON s.customer_id = c.customer_id
              LEFT JOIN users u ON s.user_id = u.user_id
              WHERE $where_sql
              ORDER BY s.sale_date DESC
              LIMIT $records_per_page OFFSET $offset";
$sales_result = $conn->query($sales_sql);

// Get today's summary
$today_sql = "SELECT 
              COUNT(*) as total_sales,
              SUM(total_amount) as total_revenue,
              SUM(subtotal) as total_subtotal
              FROM sales 
              WHERE DATE(sale_date) = CURDATE()";
$today_result = $conn->query($today_sql);
$today_stats = $today_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V-Rx Pharmacy - Sales History</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            color: #1f2937;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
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
            padding: 20px 28px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .header-left p {
            font-size: 14px;
            color: #6b7280;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: #f9fafb;
            border-radius: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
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
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            font-weight: 500;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.green {
            background: #dcfce7;
        }

        .stat-icon.blue {
            background: #dbeafe;
        }

        .stat-icon.purple {
            background: #e9d5ff;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
        }

        /* Filters */
        .filters-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }

        .filter-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #10b981;
        }

        .filter-buttons {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #10b981;
            color: white;
        }

        .btn-primary:hover {
            background: #059669;
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
        }

        /* Sales Table */
        .table-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-header h2 {
            font-size: 18px;
            font-weight: 700;
        }

        .export-btn {
            padding: 8px 16px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f9fafb;
        }

        th {
            padding: 12px 16px;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
        }

        tbody tr {
            transition: all 0.2s;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .sale-number {
            font-weight: 600;
            color: #10b981;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-cash {
            background: #dcfce7;
            color: #059669;
        }

        .badge-card {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-mobile {
            background: #fce7f3;
            color: #be185d;
        }

        .action-btn {
            padding: 6px 12px;
            background: #f3f4f6;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            color: #374151;
        }

        .action-btn:hover {
            background: #e5e7eb;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 24px;
        }

        .page-btn {
            padding: 8px 12px;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            color: #374151;
        }

        .page-btn:hover {
            border-color: #10b981;
            color: #10b981;
        }

        .page-btn.active {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }

        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .empty-state h3 {
            font-size: 18px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 14px;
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
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 24px;
            border-bottom: 2px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 20px;
            font-weight: 700;
        }

        .close-modal {
            width: 36px;
            height: 36px;
            border: none;
            background: #f3f4f6;
            border-radius: 8px;
            cursor: pointer;
            font-size: 20px;
            color: #6b7280;
            transition: all 0.3s;
        }

        .close-modal:hover {
            background: #e5e7eb;
            color: #1f2937;
        }

        .modal-body {
            padding: 24px;
        }

        .receipt-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .receipt-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px dashed #e5e7eb;
            margin-bottom: 20px;
        }

        .receipt-header h3 {
            font-size: 24px;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 8px;
        }

        .receipt-header p {
            font-size: 13px;
            color: #6b7280;
        }

        .receipt-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }

        .info-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .info-group p {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
        }

        .receipt-items {
            margin-bottom: 24px;
        }

        .receipt-items h4 {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 12px;
            text-transform: uppercase;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 12px;
            background: #f9fafb;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .item-details h5 {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .item-details p {
            font-size: 12px;
            color: #6b7280;
        }

        .item-price {
            text-align: right;
        }

        .item-price .qty {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .item-price .price {
            font-size: 14px;
            font-weight: 700;
            color: #10b981;
        }

        .receipt-summary {
            padding: 20px;
            background: #f9fafb;
            border-radius: 12px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .summary-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            padding-top: 12px;
            border-top: 2px solid #e5e7eb;
        }

        .modal-footer {
            padding: 20px 24px;
            border-top: 2px solid #f3f4f6;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn-print {
            padding: 10px 24px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-print:hover {
            background: #059669;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6b7280;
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
                    <li><a href="history.php" class="active">📊 History</a></li>
                    <li><a href="medicines.php">📦 Medicines</a></li>
                    <li><a href="categories.php">📋 Categories</a></li>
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
                    <h1>Sales History</h1>
                    <p>View and manage all transactions</p>
                </div>
                <div class="user-profile">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div class="user-info">
                        <strong><?php echo htmlspecialchars($user_name); ?></strong>
                        <span><?php echo htmlspecialchars($user_role); ?></span>
                    </div>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-label">Today's Sales</div>
                        </div>
                        <div class="stat-icon green">💰</div>
                    </div>
                    <div class="stat-value"><?php echo $today_stats['total_sales'] ?? 0; ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-label">Today's Revenue</div>
                        </div>
                        <div class="stat-icon blue">📈</div>
                    </div>
                    <div class="stat-value">₱<?php echo number_format($today_stats['total_revenue'] ?? 0, 2); ?></div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-label">Total Transactions</div>
                        </div>
                        <div class="stat-icon purple">🧾</div>
                    </div>
                    <div class="stat-value"><?php echo number_format($total_records); ?></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-card">
                <form method="GET" action="">
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" placeholder="Sale #, Customer, Cashier" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="filter-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="filter-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="filter-group">
                            <label>Payment Method</label>
                            <select name="payment_method">
                                <option value="">All Methods</option>
                                <option value="cash" <?php echo $payment_method === 'cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="card" <?php echo $payment_method === 'card' ? 'selected' : ''; ?>>Card</option>
                                <option value="mobile" <?php echo $payment_method === 'mobile' ? 'selected' : ''; ?>>Mobile</option>
                                <option value="voucher" <?php echo $payment_method === 'voucher' ? 'selected' : ''; ?>>Voucher</option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary">🔍 Apply Filters</button>
                        <a href="history.php" class="btn btn-secondary" style="text-decoration: none; display: inline-block;">Clear</a>
                    </div>
                </form>
            </div>

            <!-- Sales Table -->
            <div class="table-card">
                <div class="table-header">
                    <h2>Transaction Records</h2>
                    <button class="export-btn" onclick="alert('Export feature coming soon!')">📥 Export CSV</button>
                </div>

                <?php if ($sales_result && $sales_result->num_rows > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Sale #</th>
                                    <th>Date & Time</th>
                                    <th>Customer</th>
                                    <th>Cashier</th>
                                    <th>Payment</th>
                                    <th>Amount</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($sale = $sales_result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="sale-number"><?php echo htmlspecialchars($sale['sale_number']); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($sale['sale_date'])); ?></td>
                                        <td><?php echo $sale['customer_name'] ? htmlspecialchars($sale['customer_name']) : 'Walk-in'; ?></td>
                                        <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $sale['payment_method']; ?>">
                                                <?php echo ucfirst($sale['payment_method']); ?>
                                            </span>
                                        </td>
                                        <td style="font-weight: 600;">₱<?php echo number_format($sale['total_amount'], 2); ?></td>
                                        <td>
                                            <button class="action-btn" onclick="viewSaleDetails(<?php echo $sale['sale_id']; ?>)">
                                                👁️ View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <button class="page-btn" onclick="window.location.href='?page=<?php echo max(1, $page-1); ?>'" <?php echo $page <= 1 ? 'disabled' : ''; ?>>
                                ← Previous
                            </button>
                            
                            <?php for($i = 1; $i <= min($total_pages, 5); $i++): ?>
                                <button class="page-btn <?php echo $i === $page ? 'active' : ''; ?>" 
                                        onclick="window.location.href='?page=<?php echo $i; ?>'">
                                    <?php echo $i; ?>
                                </button>
                            <?php endfor; ?>
                            
                            <?php if ($total_pages > 5): ?>
                                <span>...</span>
                                <button class="page-btn" onclick="window.location.href='?page=<?php echo $total_pages; ?>'">
                                    <?php echo $total_pages; ?>
                                </button>
                            <?php endif; ?>
                            
                            <button class="page-btn" onclick="window.location.href='?page=<?php echo min($total_pages, $page+1); ?>'" <?php echo $page >= $total_pages ? 'disabled' : ''; ?>>
                                Next →
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <h3>No Sales Found</h3>
                        <p>No transactions match your search criteria</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Sale Details Modal -->
    <div class="modal" id="saleModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Sale Details</h2>
                <button class="close-modal" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body" id="modalBody">
                <div class="loading">Loading...</div>
            </div>
            <div class="modal-footer">
                <button class="btn-print" onclick="printReceipt()">🖨️ Print Receipt</button>
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        function viewSaleDetails(saleId) {
            const modal = document.getElementById('saleModal');
            const modalBody = document.getElementById('modalBody');
            
            modal.classList.add('show');
            modalBody.innerHTML = '<div class="loading">Loading...</div>';
            
            fetch('get_sale_details.php?sale_id=' + saleId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displaySaleDetails(data.sale, data.items);
                    } else {
                        modalBody.innerHTML = '<div class="loading">Error: ' + data.message + '</div>';
                    }
                })
                .catch(error => {
                    modalBody.innerHTML = '<div class="loading">Error loading sale details</div>';
                });
        }

        function displaySaleDetails(sale, items) {
            const modalBody = document.getElementById('modalBody');
            
            let itemsHtml = '';
            items.forEach(item => {
                itemsHtml += `
                    <div class="item-row">
                        <div class="item-details">
                            <h5>${item.medicine_name}</h5>
                            <p>${item.generic_name || 'No generic name'}</p>
                        </div>
                        <div class="item-price">
                            <div class="qty">${item.quantity} × ₱${parseFloat(item.unit_price).toFixed(2)}</div>
                            <div class="price">₱${parseFloat(item.total_price).toFixed(2)}</div>
                        </div>
                    </div>
                `;
            });
            
            const saleDate = new Date(sale.sale_date);
            const formattedDate = saleDate.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            modalBody.innerHTML = `
                <div class="receipt-container">
                    <div class="receipt-header">
                        <h3>V-Rx Pharmacy</h3>
                        <p>Your Trusted Healthcare Partner</p>
                        <p style="margin-top: 4px;">📍 Toboso, Negros Occidental, Philippines</p>
                    </div>
                    
                    <div class="receipt-info">
                        <div class="info-group">
                            <label>Sale Number</label>
                            <p>${sale.sale_number}</p>
                        </div>
                        <div class="info-group">
                            <label>Date & Time</label>
                            <p>${formattedDate}</p>
                        </div>
                        <div class="info-group">
                            <label>Customer</label>
                            <p>${sale.customer_name || 'Walk-in Customer'}</p>
                        </div>
                        <div class="info-group">
                            <label>Cashier</label>
                            <p>${sale.cashier_name}</p>
                        </div>
                        <div class="info-group">
                            <label>Payment Method</label>
                            <p style="text-transform: capitalize;">${sale.payment_method}</p>
                        </div>
                        <div class="info-group">
                            <label>Status</label>
                            <p style="color: #10b981;">✓ Completed</p>
                        </div>
                    </div>
                    
                    <div class="receipt-items">
                        <h4>Items Purchased</h4>
                        ${itemsHtml}
                    </div>
                    
                    <div class="receipt-summary">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>₱${parseFloat(sale.subtotal).toFixed(2)}</span>
                        </div>
                        <div class="summary-row">
                            <span>Discount</span>
                            <span>₱${parseFloat(sale.discount || 0).toFixed(2)}</span>
                        </div>
                        <div class="summary-row">
                            <span>Platform Fee</span>
                            <span>₱${parseFloat(sale.platform_fee).toFixed(2)}</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Amount</span>
                            <span>₱${parseFloat(sale.total_amount).toFixed(2)}</span>
                        </div>
                    </div>
                </div>
            `;
        }

        function closeModal() {
            document.getElementById('saleModal').classList.remove('show');
        }

        function printReceipt() {
            window.print();
        }

        // Close modal when clicking outside
        document.getElementById('saleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>