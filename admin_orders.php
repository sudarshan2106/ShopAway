<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$message_type = '';

if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $conn->real_escape_string($_POST['status']);
    
    if ($conn->query("UPDATE orders SET status = '$status' WHERE id = $order_id")) {
        $message = 'Order status updated successfully';
        $message_type = 'success';
    } else {
        $message = 'Error updating order status';
        $message_type = 'error';
    }
}

if (isset($_POST['bulk_update'])) {
    $order_ids = $_POST['order_ids'] ?? [];
    $bulk_status = $conn->real_escape_string($_POST['bulk_status']);
    
    if (!empty($order_ids) && !empty($bulk_status)) {
        $ids = implode(',', array_map('intval', $order_ids));
        if ($conn->query("UPDATE orders SET status = '$bulk_status' WHERE id IN ($ids)")) {
            $message = count($order_ids) . ' order(s) updated successfully';
            $message_type = 'success';
        } else {
            $message = 'Error updating orders';
            $message_type = 'error';
        }
    }
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT o.*, u.full_name, u.email, u.phone FROM orders o 
        JOIN users u ON o.user_id = u.id WHERE 1=1";

if ($status_filter) {
    $status_filter = $conn->real_escape_string($status_filter);
    $sql .= " AND o.status = '$status_filter'";
}

if ($search) {
    $search = $conn->real_escape_string($search);
    $sql .= " AND (u.full_name LIKE '%$search%' OR o.id LIKE '%$search%')";
}

$sql .= " ORDER BY o.created_at DESC";
$orders = $conn->query($sql);

$status_counts = $conn->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
$counts = [];
while($row = $status_counts->fetch_assoc()) {
    $counts[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - ShopAway Admin</title>
<style>
:root {
    --primary-color: #4f46e5;
    --primary-hover: #4338ca;
    --secondary-color: #64748b;
    --success-color: #10b981;
    --warning-color: #f59e0b;
    --danger-color: #ef4444;
    --info-color: #3b82f6;
    --dark-bg: #1e293b;
    --light-bg: #f8fafc;
    --white: #ffffff;
    --text-primary: #1e293b;
    --text-secondary: #64748b;
    --border-color: #e2e8f0;
    --sidebar-width: 260px;
    --header-height: 70px;
    --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --transition: all 0.3s ease;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

body {
    background-color: var(--light-bg);
    color: var(--text-primary);
    line-height: 1.6;
}

a {
    text-decoration: none;
    color: inherit;
}

/* Layout */
.admin-wrapper {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.admin-sidebar {
    width: var(--sidebar-width);
    background-color: var(--dark-bg);
    color: var(--white);
    display: flex;
    flex-direction: column;
    position: fixed;
    height: 100vh;
    z-index: 100;
    box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
}

.sidebar-header {
    height: var(--header-height);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding: 1rem;
}

.sidebar-header h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--white);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.sidebar-header p {
    font-size: 0.875rem;
    color: var(--text-secondary);
    opacity: 0.8;
}

.sidebar-nav {
    flex: 1;
    padding: 1.5rem 0;
    overflow-y: auto;
}

.nav-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 1.5rem;
    color: rgba(255, 255, 255, 0.7);
    transition: var(--transition);
    font-weight: 500;
    border-left: 3px solid transparent;
}

.nav-item:hover, .nav-item.active {
    background-color: rgba(255, 255, 255, 0.05);
    color: var(--white);
}

.nav-item.active {
    border-left-color: var(--primary-color);
    background-color: rgba(79, 70, 229, 0.1);
}

.nav-item i {
    width: 24px;
    margin-right: 10px;
    text-align: center;
}

.nav-item.logout {
    margin-top: auto;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--danger-color);
}

.nav-item.logout:hover {
    background-color: rgba(239, 68, 68, 0.1);
}

/* Main Content */
.admin-content {
    flex: 1;
    margin-left: var(--sidebar-width);
    padding: 2rem;
    overflow-x: hidden;
}

.admin-header {
    margin-bottom: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.admin-header h1 {
    font-size: 1.875rem;
    font-weight: 700;
    color: var(--text-primary);
}

/* Quick Stats */
.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.quick-stat-card {
    background: var(--white);
    padding: 1.5rem;
    border-radius: 1rem;
    box-shadow: var(--card-shadow);
    cursor: pointer;
    transition: var(--transition);
    border: 1px solid var(--border-color);
    position: relative;
    overflow: hidden;
}

.quick-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    border-color: var(--primary-color);
}

.quick-stat-card h4 {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.quick-stat-card p {
    color: var(--text-secondary);
    font-weight: 500;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

/* Dashboard Card */
.dashboard-card {
    background: var(--white);
    border-radius: 1rem;
    box-shadow: var(--card-shadow);
    padding: 1.5rem;
    border: 1px solid var(--border-color);
}

/* Filters */
.filter-section {
    margin-bottom: 1.5rem;
    padding-bottom: 1.5rem;
    border-bottom: 1px solid var(--border-color);
}

.filter-form {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    align-items: center;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

input[type="text"], select {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    font-size: 0.95rem;
    color: var(--text-primary);
    background-color: var(--white);
    transition: var(--transition);
}

input[type="text"]:focus, select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

/* Buttons */
.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 0.5rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.95rem;
}

.btn-primary {
    background-color: var(--primary-color);
    color: var(--white);
}

.btn-primary:hover {
    background-color: var(--primary-hover);
    transform: translateY(-1px);
}

.btn-secondary {
    background-color: var(--white);
    color: var(--text-secondary);
    border: 1px solid var(--border-color);
}

.btn-secondary:hover {
    background-color: var(--light-bg);
    color: var(--text-primary);
}

.btn-full {
    width: 100%;
    justify-content: center;
}

/* Bulk Actions */
.bulk-actions {
    background-color: rgba(79, 70, 229, 0.05);
    padding: 1rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    display: none;
    align-items: center;
    gap: 1rem;
    border: 1px solid rgba(79, 70, 229, 0.2);
    animation: fadeIn 0.3s ease;
}

.bulk-actions.active {
    display: flex;
}

#selectedCount {
    font-weight: 600;
    color: var(--primary-color);
    min-width: 80px;
}

/* Table */
.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.data-table th, .data-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
}

.data-table th {
    background-color: var(--light-bg);
    font-weight: 600;
    color: var(--text-secondary);
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    position: sticky;
    top: 0;
}

.data-table tr:hover td {
    background-color: rgba(0, 0, 0, 0.01);
}

.data-table tr:last-child td {
    border-bottom: none;
}

/* Checkbox */
input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--primary-color);
}

/* Status Badges */
.status-badge {
    padding: 0.35rem 0.75rem;
    border-radius: 2rem;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    text-transform: capitalize;
}

.status-pending { background-color: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
.status-processing { background-color: rgba(59, 130, 246, 0.1); color: var(--info-color); }
.status-shipped { background-color: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
.status-completed { background-color: rgba(16, 185, 129, 0.1); color: var(--success-color); }
.status-cancelled { background-color: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

/* Action Buttons */
.btn-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    color: var(--text-secondary);
}

.btn-view:hover {
    background-color: rgba(59, 130, 246, 0.1);
    color: var(--info-color);
}

/* Modal */
.status-update-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: var(--transition);
    backdrop-filter: blur(4px);
}

.status-update-modal.active {
    opacity: 1;
    visibility: visible;
}

.modal-content {
    background-color: var(--white);
    width: 100%;
    max-width: 500px;
    border-radius: 1rem;
    padding: 2rem;
    transform: scale(0.9);
    transition: var(--transition);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.status-update-modal.active .modal-content {
    transform: scale(1);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.modal-header h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-primary);
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.25rem;
    color: var(--text-secondary);
    cursor: pointer;
    transition: var(--transition);
}

.modal-close:hover {
    color: var(--danger-color);
    transform: rotate(90deg);
}

/* Status Options */
.status-options {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.status-option {
    display: flex;
    align-items: center;
    padding: 1rem;
    border: 1px solid var(--border-color);
    border-radius: 0.75rem;
    cursor: pointer;
    transition: var(--transition);
    position: relative;
}

.status-option:hover {
    border-color: var(--primary-color);
    background-color: rgba(79, 70, 229, 0.02);
}

.status-option input[type="radio"] {
    position: absolute;
    opacity: 0;
}

.status-option input[type="radio"]:checked + .status-icon {
    transform: scale(1.1);
}

.status-option:has(input:checked) {
    border-color: var(--primary-color);
    background-color: rgba(79, 70, 229, 0.05);
    box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.1);
}

.status-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.1rem;
    transition: var(--transition);
}

.status-pending-icon { background-color: rgba(245, 158, 11, 0.1); color: var(--warning-color); }
.status-processing-icon { background-color: rgba(59, 130, 246, 0.1); color: var(--info-color); }
.status-shipped-icon { background-color: rgba(99, 102, 241, 0.1); color: var(--primary-color); }
.status-completed-icon { background-color: rgba(16, 185, 129, 0.1); color: var(--success-color); }
.status-cancelled-icon { background-color: rgba(239, 68, 68, 0.1); color: var(--danger-color); }

.status-option strong {
    display: block;
    color: var(--text-primary);
    margin-bottom: 0.2rem;
}

.status-option p {
    font-size: 0.85rem;
    color: var(--text-secondary);
}

/* Alerts */
.alert {
    padding: 1rem 1.5rem;
    border-radius: 0.75rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
}

.alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    color: var(--success-color);
    border: 1px solid rgba(16, 185, 129, 0.2);
}

.alert-error {
    background-color: rgba(239, 68, 68, 0.1);
    color: var(--danger-color);
    border: 1px solid rgba(239, 68, 68, 0.2);
}

/* Responsive */
@media (max-width: 1024px) {
    .admin-sidebar {
        width: 80px;
    }
    
    .sidebar-header h2 span, 
    .sidebar-header p,
    .nav-item span {
        display: none;
    }
    
    .sidebar-header h2 {
        justify-content: center;
    }
    
    .nav-item {
        justify-content: center;
        padding: 1rem;
    }
    
    .nav-item i {
        margin-right: 0;
        font-size: 1.25rem;
    }
    
    .admin-content {
        margin-left: 80px;
    }
}

@media (max-width: 768px) {
    .admin-wrapper {
        flex-direction: column;
    }
    
    .admin-sidebar {
        width: 100%;
        height: auto;
        position: relative;
        flex-direction: row;
        align-items: center;
        padding: 0.5rem;
    }
    
    .sidebar-header {
        height: auto;
        border-bottom: none;
        padding: 0.5rem;
        margin-right: auto;
    }
    
    .sidebar-nav {
        display: flex;
        padding: 0;
        overflow-x: auto;
    }
    
    .nav-item {
        padding: 0.5rem 1rem;
        border-left: none;
        border-bottom: 3px solid transparent;
    }
    
    .nav-item.active {
        border-bottom-color: var(--primary-color);
        background: none;
    }
    
    .admin-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .quick-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-shopping-bag"></i> ShopAway</h2>
                <p>Admin Panel</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
                <a href="admin_products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="admin_orders.php" class="nav-item active">
                    <i class="fas fa-shopping-cart"></i> Orders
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
                <h1>Orders Management</h1>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="quick-stats">
                <div class="quick-stat-card" onclick="window.location.href='admin_orders.php'">
                    <h4><?php echo array_sum($counts); ?></h4>
                    <p>Total Orders</p>
                </div>
                <div class="quick-stat-card" onclick="window.location.href='admin_orders.php?status=pending'">
                    <h4><?php echo $counts['pending'] ?? 0; ?></h4>
                    <p>Pending</p>
                </div>
                <div class="quick-stat-card" onclick="window.location.href='admin_orders.php?status=processing'">
                    <h4><?php echo $counts['processing'] ?? 0; ?></h4>
                    <p>Processing</p>
                </div>
                <div class="quick-stat-card" onclick="window.location.href='admin_orders.php?status=shipped'">
                    <h4><?php echo $counts['shipped'] ?? 0; ?></h4>
                    <p>Shipped</p>
                </div>
                <div class="quick-stat-card" onclick="window.location.href='admin_orders.php?status=completed'">
                    <h4><?php echo $counts['completed'] ?? 0; ?></h4>
                    <p>Delivered</p>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search by order ID or customer..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="filter-group">
                            <select name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $status_filter == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="admin_orders.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </form>
                </div>
                
                <form method="POST" id="bulkForm">
                    <div class="bulk-actions" id="bulkActions">
                        <span id="selectedCount">0 selected</span>
                        <select name="bulk_status" required>
                            <option value="">Change Status</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <button type="submit" name="bulk_update" class="btn btn-primary">
                            <i class="fas fa-check"></i> Update Selected
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>
                                        <input type="checkbox" id="selectAll" onclick="toggleSelectAll()">
                                    </th>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Contact</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($orders->num_rows > 0): ?>
                                    <?php while($order = $orders->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="order_ids[]" value="<?php echo $order['id']; ?>" class="order-checkbox" onchange="updateBulkActions()">
                                            </td>
                                            <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                            <td>
                                                <div><?php echo htmlspecialchars($order['email']); ?></div>
                                                <div><?php echo htmlspecialchars($order['phone']); ?></div>
                                            </td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $order['status']; ?>" 
                                                      onclick="openStatusModal(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')" 
                                                      style="cursor: pointer;" 
                                                      title="Click to change status">
                                                    <?php 
                                                    $status_labels = [
                                                        'pending' => 'Pending',
                                                        'processing' => 'Processing',
                                                        'shipped' => 'Shipped',
                                                        'completed' => 'Completed',
                                                        'cancelled' => 'Cancelled'
                                                    ];
                                                    echo $status_labels[$order['status']];
                                                    ?>
                                                    <i class="fas fa-edit" style="margin-left: 5px; font-size: 0.8rem;"></i>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                            <td class="actions">
                                                <a href="admin_order_details.php?id=<?php echo $order['id']; ?>" 
                                                   class="btn-icon btn-view" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No orders found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Status Update Modal -->
    <div class="status-update-modal" id="statusModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Order Status</h2>
                <button class="modal-close" onclick="closeStatusModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" id="statusForm">
                <input type="hidden" name="order_id" id="modalOrderId">
                <input type="hidden" name="update_status" value="1">
                
                <div class="status-options">
                    <label class="status-option">
                        <input type="radio" name="status" value="pending" id="status-pending">
                        <div class="status-icon status-pending-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <strong>Pending</strong>
                            <p>Order placed, awaiting processing</p>
                        </div>
                    </label>
                    
                    <label class="status-option">
                        <input type="radio" name="status" value="processing" id="status-processing">
                        <div class="status-icon status-processing-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div>
                            <strong>Processing</strong>
                            <p>Order is being prepared</p>
                        </div>
                    </label>
                    
                    <label class="status-option">
                        <input type="radio" name="status" value="shipped" id="status-shipped">
                        <div class="status-icon status-shipped-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div>
                            <strong>Shipped</strong>
                            <p>Order is out for delivery</p>
                        </div>
                    </label>
                    
                    <label class="status-option">
                        <input type="radio" name="status" value="completed" id="status-completed">
                        <div class="status-icon status-completed-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <strong>Delivered</strong>
                            <p>Order successfully delivered</p>
                        </div>
                    </label>
                    
                    <label class="status-option">
                        <input type="radio" name="status" value="cancelled" id="status-cancelled">
                        <div class="status-icon status-cancelled-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div>
                            <strong>Cancelled</strong>
                            <p>Order has been cancelled</p>
                        </div>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full" style="margin-top: 1.5rem;">
                    <i class="fas fa-save"></i> Update Status
                </button>
            </form>
        </div>
    </div>

    <script>
        function openStatusModal(orderId, currentStatus) {
            document.getElementById('modalOrderId').value = orderId;
            document.getElementById('status-' + currentStatus).checked = true;
            document.getElementById('statusModal').classList.add('active');
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        document.getElementById('statusModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeStatusModal();
            }
        });
        
        // Select All functionality
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.order-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkActions();
        }
        
        // Update bulk actions visibility
        function updateBulkActions() {
            const checkboxes = document.querySelectorAll('.order-checkbox:checked');
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            
            if (checkboxes.length > 0) {
                bulkActions.classList.add('active');
                selectedCount.textContent = checkboxes.length + ' selected';
            } else {
                bulkActions.classList.remove('active');
            }
        }
        
        // Status option click handler
        document.querySelectorAll('.status-option').forEach(option => {
            option.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeStatusModal();
            }
        });
    </script>
</body>
</html>
