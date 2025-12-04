<?php
// admin_returns.php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Handle return status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_return_status'])) {
    $return_id = intval($_POST['return_id']);
    $status = $conn->real_escape_string($_POST['status']);
    $admin_notes = $conn->real_escape_string($_POST['admin_notes']);
    
    $update_query = "UPDATE returns SET status = '$status', admin_notes = '$admin_notes', updated_at = NOW() WHERE id = $return_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['success_message'] = "Return status updated successfully.";
        header("Location: admin_returns.php");
        exit();
    } else {
        $_SESSION['error_message'] = "Failed to update return status.";
    }
}

// Get return statistics
$pending_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'pending'")->fetch_assoc()['count'];
$approved_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'approved'")->fetch_assoc()['count'];
$completed_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'completed'")->fetch_assoc()['count'];
$total_returns = $conn->query("SELECT COUNT(*) as count FROM returns")->fetch_assoc()['count'];

// Get counts for sidebar
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];

// Get all returns
$returns_query = "SELECT r.*, u.full_name, u.email, o.id as order_id 
                  FROM returns r 
                  JOIN users u ON r.user_id = u.id 
                  JOIN orders o ON r.order_id = o.id 
                  ORDER BY r.created_at DESC";
$returns_result = $conn->query($returns_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Returns - ShopAway</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #2c3e50;
        }

        /* Admin Wrapper */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .sidebar-header p {
            opacity: 0.7;
            font-size: 0.9rem;
        }

        .sidebar-nav {
            padding: 1rem 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-item i {
            width: 25px;
            margin-right: 1rem;
            font-size: 1.1rem;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-item.active {
            background: rgba(52, 152, 219, 0.2);
            border-left-color: #3498db;
            color: white;
        }

        .nav-badge {
            background: #e74c3c;
            color: white;
            border-radius: 20px;
            padding: 0.25rem 0.5rem;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: auto;
        }

        .nav-item.logout {
            margin-top: 2rem;
            color: #e74c3c;
        }

        .nav-item.logout:hover {
            background: rgba(231, 76, 60, 0.1);
        }

        /* Main Content Area */
        .admin-main {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: #f8f9fa;
            flex: 1;
            width: calc(100% - 280px);
        }

        .admin-header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 5px solid #3498db;
        }

        .admin-header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .admin-header p {
            margin: 0.5rem 0 0 0;
            color: #7f8c8d;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        /* Returns Layout */
        .returns-layout {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        /* Statistics Section */
        .stats-section {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            border: 1px solid #e9ecef;
        }

        .stats-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.5rem 2rem;
            color: white;
        }

        .stats-header h2 {
            margin: 0;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 0;
        }

        .stat-card {
            padding: 2rem;
            text-align: center;
            border-right: 1px solid #e9ecef;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:last-child {
            border-right: none;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            z-index: 1;
        }

        .stat-card.quests {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card.quests::before {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card.pending {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card.pending::before {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card.approved {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .stat-card.approved::before {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .stat-card.completed {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .stat-card.completed::before {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: white;
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: white;
            display: block;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .stat-label {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Returns Table Section */
        .table-section {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            border: 1px solid #e9ecef;
        }

        .table-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            padding: 1.5rem 2rem;
            color: white;
        }

        .table-header h2 {
            margin: 0;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .returns-table {
            width: 100%;
            border-collapse: collapse;
        }

        .returns-table th {
            background: #f8f9fa;
            padding: 1.2rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .returns-table td {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .returns-table tbody tr {
            transition: all 0.3s ease;
        }

        .returns-table tbody tr:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            transform: scale(1.01);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .customer-cell {
            min-width: 200px;
        }

        .customer-name {
            font-weight: 600;
            color: #2c3e50;
            display: block;
            margin-bottom: 0.25rem;
        }

        .customer-email {
            color: #7f8c8d;
            font-size: 0.85rem;
        }

        .status-badge {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .status-pending {
            background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
            color: #856404;
        }

        .status-approved {
            background: linear-gradient(135deg, #55efc4 0%, #00b894 100%);
            color: white;
        }

        .status-rejected {
            background: linear-gradient(135deg, #fab1a0 0%, #ff7675 100%);
            color: white;
        }

        .status-completed {
            background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
            color: white;
        }

        .btn-view {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            text-decoration: none;
            font-size: 0.8rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }

        /* Modal Styles */
        .return-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            border: 1px solid #e9ecef;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.5rem 2rem;
            color: white;
            border-radius: 20px 20px 0 0;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .close-modal {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            font-size: 1.5rem;
            color: white;
            cursor: pointer;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .close-modal:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 2rem;
        }

        .detail-group {
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 15px;
            border-left: 4px solid #3498db;
        }

        .detail-label {
            display: block;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            display: block;
            color: #2c3e50;
            font-size: 1rem;
            line-height: 1.5;
        }

        .customer-info {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin-top: 0.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            background: white;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px solid #e9ecef;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
            color: #3498db;
        }

        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }

        .empty-state p {
            font-size: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 70px;
            }
            
            .admin-main {
                margin-left: 70px;
                width: calc(100% - 70px);
                padding: 1rem;
            }
            
            .admin-header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                border-right: none;
                border-bottom: 1px solid #e9ecef;
            }
            
            .returns-table {
                font-size: 0.8rem;
            }
            
            .returns-table th,
            .returns-table td {
                padding: 0.8rem 1rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .admin-sidebar {
                width: 0;
                transform: translateX(-100%);
            }
            
            .admin-main {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-shopping-bag"></i> ShopAway</h2>
                <p>Admin Panel</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                    <span class="nav-badge"><?php echo $total_products; ?></span>
                </a>
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                    <span class="nav-badge"><?php echo $total_orders; ?></span>
                </a>
                <a href="admin_returns.php" class="nav-item active">
                    <i class="fas fa-undo"></i>
                    <span>Returns</span>
                    <span class="nav-badge"><?php echo $total_returns; ?></span>
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                    <span class="nav-badge"><?php echo $total_users; ?></span>
                </a>
                <a href="admin_categories.php" class="nav-item">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                    <span class="nav-badge"><?php echo $total_categories; ?></span>
                </a>
                <a href="admin_reviews.php" class="nav-item">
                    <i class="fas fa-star"></i>
                    <span>Reviews</span>
                </a>
                <a href="admin_settings.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="index.php" class="nav-item">
                    <i class="fas fa-globe"></i>
                    <span>View Store</span>
                </a>
                <a href="admin_logout.php" class="nav-item logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <div>
                    <h1><i class="fas fa-undo"></i> Manage Returns</h1>
                    <p>View and manage customer return requests</p>
                </div>
                <div class="admin-user">
                    <i class="fas fa-user-shield"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                </div>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <div class="returns-layout">
                <!-- Statistics Section -->
                <div class="stats-section">
                    <div class="stats-header">
                        <h2><i class="fas fa-chart-bar"></i> Return Statistics</h2>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card quests">
                            <div class="stat-icon">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <span class="stat-number"><?php echo $completed_returns; ?></span>
                            <span class="stat-label">Completed Returns</span>
                        </div>
                        <div class="stat-card pending">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <span class="stat-number"><?php echo $pending_returns; ?></span>
                            <span class="stat-label">Pending Returns</span>
                        </div>
                        <div class="stat-card approved">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <span class="stat-number"><?php echo $approved_returns; ?></span>
                            <span class="stat-label">Approved Returns</span>
                        </div>
                        <div class="stat-card completed">
                            <div class="stat-icon">
                                <i class="fas fa-undo"></i>
                            </div>
                            <span class="stat-number"><?php echo $total_returns; ?></span>
                            <span class="stat-label">Total Returns</span>
                        </div>
                    </div>
                </div>

                <!-- Returns Table Section -->
                <div class="table-section">
                    <div class="table-header">
                        <h2><i class="fas fa-list"></i> Return Requests</h2>
                    </div>

                    <div class="table-responsive">
                        <table class="returns-table">
                            <thead>
                                <tr>
                                    <th>Return ID</th>
                                    <th>Customer</th>
                                    <th>Return Reason</th>
                                    <th>Status</th>
                                    <th>Submitted Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($returns_result->num_rows > 0): ?>
                                    <?php while($return = $returns_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong>#<?php echo str_pad($return['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                            <td class="customer-cell">
                                                <span class="customer-name"><?php echo htmlspecialchars($return['full_name']); ?></span>
                                                <span class="customer-email"><?php echo htmlspecialchars($return['email']); ?></span>
                                            </td>
                                            <td><?php echo htmlspecialchars($return['return_reason']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $return['status']; ?>">
                                                    <?php echo ucfirst($return['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d M Y, h:i A', strtotime($return['created_at'])); ?></td>
                                            <td>
                                                <button class="btn-view" onclick="openReturnModal(<?php echo htmlspecialchars(json_encode($return)); ?>)">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <i class="fas fa-undo"></i>
                                                <h3>No Return Requests</h3>
                                                <p>No return requests have been submitted yet.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Return Details Modal -->
    <div id="returnModal" class="return-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-undo"></i> Return Request Details</h2>
                <button class="close-modal" onclick="closeReturnModal()">&times;</button>
            </div>
            <div class="modal-body" id="returnModalContent">
                <!-- Dynamic content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
    function openReturnModal(returnData) {
        const content = `
            <div class="detail-group">
                <span class="detail-label">CUSTOMER</span>
                <div class="customer-info">
                    <span class="detail-value" style="font-weight: 600;">${returnData.full_name}</span>
                    <br>
                    <span style="color: #7f8c8d; font-size: 0.9rem;">${returnData.email}</span>
                </div>
            </div>

            <div class="detail-group">
                <span class="detail-label">RETURN REASON</span>
                <span class="detail-value">${returnData.return_reason}</span>
            </div>

            <div class="detail-group">
                <span class="detail-label">STATUS</span>
                <span class="detail-value">
                    <span class="status-badge status-${returnData.status}">${returnData.status.charAt(0).toUpperCase() + returnData.status.slice(1)}</span>
                </span>
            </div>

            <div class="detail-group">
                <span class="detail-label">SUBMITTED DATE</span>
                <span class="detail-value">${new Date(returnData.created_at).toLocaleDateString('en-IN', { 
                    day: '2-digit', month: 'short', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                })}</span>
            </div>

            ${returnData.return_details ? `
            <div class="detail-group">
                <span class="detail-label">RETURN DETAILS</span>
                <p style="margin: 0.5rem 0 0 0; color: #2c3e50; line-height: 1.5;">${returnData.return_details}</p>
            </div>
            ` : ''}

            <form method="POST" action="">
                <input type="hidden" name="return_id" value="${returnData.id}">
                <div class="form-group">
                    <label for="status">UPDATE STATUS</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="pending" ${returnData.status === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="approved" ${returnData.status === 'approved' ? 'selected' : ''}>Approved</option>
                        <option value="rejected" ${returnData.status === 'rejected' ? 'selected' : ''}>Rejected</option>
                        <option value="completed" ${returnData.status === 'completed' ? 'selected' : ''}>Completed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="admin_notes">ADMIN NOTES</label>
                    <textarea id="admin_notes" name="admin_notes" class="form-control" placeholder="Add any notes or instructions for the customer..." rows="4">${returnData.admin_notes || ''}</textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeReturnModal()">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button type="submit" name="update_return_status" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </div>
            </form>
        `;
        
        document.getElementById('returnModalContent').innerHTML = content;
        document.getElementById('returnModal').style.display = 'flex';
    }

    function closeReturnModal() {
        document.getElementById('returnModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('returnModal');
        if (event.target == modal) {
            closeReturnModal();
        }
    }
    </script>
</body>
</html>