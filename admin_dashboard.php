<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'")->fetch_assoc()['total'];

$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$completed_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'")->fetch_assoc()['count'];
$cancelled_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'cancelled'")->fetch_assoc()['count'];

// Return statistics
$total_returns = $conn->query("SELECT COUNT(*) as count FROM returns")->fetch_assoc()['count'];
$pending_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'pending'")->fetch_assoc()['count'];
$approved_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'approved'")->fetch_assoc()['count'];
$completed_returns = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'completed'")->fetch_assoc()['count'];

// Recent returns
$recent_returns = $conn->query("SELECT r.*, u.full_name, u.email, o.id as order_id 
                               FROM returns r 
                               JOIN users u ON r.user_id = u.id 
                               JOIN orders o ON r.order_id = o.id 
                               ORDER BY r.created_at DESC LIMIT 5");

$recent_orders = $conn->query("SELECT o.*, u.full_name, u.email FROM orders o 
                               JOIN users u ON o.user_id = u.id 
                               ORDER BY o.created_at DESC LIMIT 5");

$top_products = $conn->query("SELECT p.name, SUM(oi.quantity) as sold, SUM(oi.quantity * oi.price) as revenue 
                              FROM order_items oi 
                              JOIN products p ON oi.product_id = p.id 
                              GROUP BY oi.product_id 
                              ORDER BY sold DESC LIMIT 5");

$low_stock = $conn->query("SELECT * FROM products WHERE stock < 10 ORDER BY stock ASC LIMIT 5");

$monthly_revenue = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                                 SUM(total_amount) as revenue 
                                 FROM orders 
                                 WHERE status != 'cancelled' 
                                 GROUP BY month 
                                 ORDER BY month DESC LIMIT 6");

// Recent cancellations
$recent_cancellations = $conn->query("SELECT o.*, u.full_name, u.email, o.cancel_reason, o.cancelled_by, o.cancelled_at 
                                     FROM orders o 
                                     JOIN users u ON o.user_id = u.id 
                                     WHERE o.status = 'cancelled' 
                                     ORDER BY o.cancelled_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ShopAway</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.blue { border-left: 4px solid #3498db; }
        .stat-card.green { border-left: 4px solid #2ecc71; }
        .stat-card.orange { border-left: 4px solid #e67e22; }
        .stat-card.purple { border-left: 4px solid #9b59b6; }
        .stat-card.red { border-left: 4px solid #e74c3c; }
        .stat-card.teal { border-left: 4px solid #1abc9c; }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-card.blue .stat-icon { background: #3498db; }
        .stat-card.green .stat-icon { background: #2ecc71; }
        .stat-card.orange .stat-icon { background: #e67e22; }
        .stat-card.purple .stat-icon { background: #9b59b6; }
        .stat-card.red .stat-icon { background: #e74c3c; }
        .stat-card.teal .stat-icon { background: #1abc9c; }
        
        .stat-info h3 {
            font-size: 1.8rem;
            margin: 0;
            color: #2c3e50;
        }
        
        .stat-info p {
            margin: 0.25rem 0 0 0;
            color: #7f8c8d;
            font-weight: 500;
        }
        
        .dashboard-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .card-header h2 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.2rem;
        }
        
        .order-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            padding: 1.5rem;
        }
        
        .order-stat {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 8px;
            background: #f8f9fa;
        }
        
        .order-stat.pending { border-left: 4px solid #f39c12; }
        .order-stat.completed { border-left: 4px solid #27ae60; }
        .order-stat.cancelled { border-left: 4px solid #e74c3c; }
        
        .order-stat i {
            font-size: 1.5rem;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: white;
        }
        
        .order-stat.pending i { background: #f39c12; }
        .order-stat.completed i { background: #27ae60; }
        .order-stat.cancelled i { background: #e74c3c; }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th,
        .data-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .data-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce7ff; color: #004085; }
        .status-shipped { background: #d1ecf1; color: #0c5460; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .return-status-pending { background: #fff3cd; color: #856404; }
        .return-status-approved { background: #d1ecf1; color: #0c5460; }
        .return-status-rejected { background: #f8d7da; color: #721c24; }
        .return-status-completed { background: #d4edda; color: #155724; }
        
        .top-products-list,
        .low-stock-list,
        .returns-list {
            padding: 0;
        }
        
        .top-product-item,
        .low-stock-item,
        .return-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .top-product-item:last-child,
        .low-stock-item:last-child,
        .return-item:last-child {
            border-bottom: none;
        }
        
        .product-info h4,
        .low-stock-item h4,
        .return-item h4 {
            margin: 0 0 0.25rem 0;
            color: #2c3e50;
        }
        
        .product-info p,
        .low-stock-item p,
        .return-item p {
            margin: 0;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .product-revenue {
            font-weight: 600;
            color: #27ae60;
        }
        
        .stock-low { color: #e67e22; font-weight: 600; }
        .stock-out { color: #e74c3c; font-weight: 600; }
        
        .revenue-chart {
            padding: 1.5rem;
        }
        
        .chart-bars {
            display: flex;
            align-items: end;
            gap: 1rem;
            height: 200px;
            padding: 1rem 0;
        }
        
        .chart-bar-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-bar {
            background: linear-gradient(to top, #3498db, #2980b9);
            border-radius: 4px 4px 0 0;
            width: 100%;
            position: relative;
            transition: height 0.3s ease;
        }
        
        .bar-value {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            white-space: nowrap;
        }
        
        .bar-label {
            font-size: 0.8rem;
            color: #7f8c8d;
            text-align: center;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 1.5rem;
        }
        
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            text-decoration: none;
            color: #495057;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            background: #e9ecef;
            border-color: #3498db;
            color: #3498db;
            transform: translateY(-2px);
        }
        
        .quick-action-btn i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .cancel-reason {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-shopping-bag"></i> ShopAway</h2>
                <p>Admin Panel</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item active">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
                <a href="admin_returns.php" class="nav-item">
                    <i class="fas fa-undo"></i> Returns
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="admin_categories.php" class="nav-item">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="index.php" class="nav-item">
                    <i class="fas fa-globe"></i> View Store
                </a>
                <a href="admin_logout.php" class="nav-item logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </aside>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1>Dashboard</h1>
                <div class="admin-user">
                    <i class="fas fa-user-shield"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card green">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_products; ?></h3>
                        <p>Total Products</p>
                    </div>
                </div>
                
                <div class="stat-card orange">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_orders; ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
                
                <div class="stat-card purple">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?php echo number_format($total_revenue, 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
                
                <div class="stat-card red">
                    <div class="stat-icon">
                        <i class="fas fa-undo"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_returns; ?></h3>
                        <p>Total Returns</p>
                    </div>
                </div>
                
                <div class="stat-card teal">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $pending_returns; ?></h3>
                        <p>Pending Returns</p>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-row">
                <div class="dashboard-col-8">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-chart-bar"></i> Order Statistics</h2>
                        </div>
                        <div class="order-stats">
                            <div class="order-stat pending">
                                <i class="fas fa-clock"></i>
                                <div>
                                    <h3><?php echo $pending_orders; ?></h3>
                                    <p>Pending Orders</p>
                                </div>
                            </div>
                            <div class="order-stat completed">
                                <i class="fas fa-check-circle"></i>
                                <div>
                                    <h3><?php echo $completed_orders; ?></h3>
                                    <p>Completed Orders</p>
                                </div>
                            </div>
                            <div class="order-stat cancelled">
                                <i class="fas fa-times-circle"></i>
                                <div>
                                    <h3><?php echo $cancelled_orders; ?></h3>
                                    <p>Cancelled Orders</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-list"></i> Recent Orders</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $recent_orders->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td><span class="status-badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-col-4">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-trophy"></i> Top Products</h2>
                        </div>
                        <div class="top-products-list">
                            <?php while($product = $top_products->fetch_assoc()): ?>
                                <div class="top-product-item">
                                    <div class="product-info">
                                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                        <p><?php echo $product['sold']; ?> sold</p>
                                    </div>
                                    <div class="product-revenue">
                                        $<?php echo number_format($product['revenue'], 2); ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-undo"></i> Recent Returns</h2>
                        </div>
                        <div class="returns-list">
                            <?php while($return = $recent_returns->fetch_assoc()): ?>
                                <div class="return-item">
                                    <div>
                                        <h4>Order #<?php echo str_pad($return['order_id'], 6, '0', STR_PAD_LEFT); ?></h4>
                                        <p><?php echo htmlspecialchars($return['full_name']); ?></p>
                                        <span class="status-badge return-status-<?php echo $return['status']; ?>">
                                            <?php echo ucfirst($return['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-exclamation-triangle"></i> Low Stock Alert</h2>
                        </div>
                        <div class="low-stock-list">
                            <?php while($item = $low_stock->fetch_assoc()): ?>
                                <div class="low-stock-item">
                                    <div>
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p class="stock-<?php echo $item['stock'] == 0 ? 'out' : 'low'; ?>">
                                            <?php echo $item['stock']; ?> in stock
                                        </p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-row">
                <div class="dashboard-col-8">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-chart-line"></i> Monthly Revenue</h2>
                        </div>
                        <div class="revenue-chart">
                            <?php 
                            $months = [];
                            $revenues = [];
                            while($rev = $monthly_revenue->fetch_assoc()) {
                                $months[] = $rev['month'];
                                $revenues[] = $rev['revenue'];
                            }
                            $months = array_reverse($months);
                            $revenues = array_reverse($revenues);
                            $max_revenue = max($revenues);
                            ?>
                            <div class="chart-bars">
                                <?php for($i = 0; $i < count($months); $i++): ?>
                                    <div class="chart-bar-wrapper">
                                        <div class="chart-bar" style="height: <?php echo ($revenues[$i] / $max_revenue) * 100; ?>%">
                                            <span class="bar-value">$<?php echo number_format($revenues[$i], 0); ?></span>
                                        </div>
                                        <span class="bar-label"><?php echo date('M Y', strtotime($months[$i] . '-01')); ?></span>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-col-4">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-times-circle"></i> Recent Cancellations</h2>
                        </div>
                        <div class="returns-list">
                            <?php while($cancellation = $recent_cancellations->fetch_assoc()): ?>
                                <div class="return-item">
                                    <div>
                                        <h4>Order #<?php echo str_pad($cancellation['id'], 6, '0', STR_PAD_LEFT); ?></h4>
                                        <p><?php echo htmlspecialchars($cancellation['full_name']); ?></p>
                                        <?php if ($cancellation['cancel_reason']): ?>
                                            <p class="cancel-reason"><?php echo htmlspecialchars($cancellation['cancel_reason']); ?></p>
                                        <?php endif; ?>
                                        <small>Cancelled by: <?php echo ucfirst($cancellation['cancelled_by']); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                        </div>
                        <div class="quick-actions">
                            <a href="admin_products.php?action=add" class="quick-action-btn">
                                <i class="fas fa-plus"></i>
                                <span>Add Product</span>
                            </a>
                            <a href="admin_orders.php" class="quick-action-btn">
                                <i class="fas fa-shopping-cart"></i>
                                <span>Manage Orders</span>
                            </a>
                            <a href="admin_returns.php" class="quick-action-btn">
                                <i class="fas fa-undo"></i>
                                <span>Manage Returns</span>
                            </a>
                            <a href="admin_users.php" class="quick-action-btn">
                                <i class="fas fa-users"></i>
                                <span>View Users</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>