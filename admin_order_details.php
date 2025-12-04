<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id == 0) {
    header('Location: admin_orders.php');
    exit();
}

$message = '';
$message_type = '';

if (isset($_POST['update_status'])) {
    $status = $conn->real_escape_string($_POST['status']);
    
    if ($conn->query("UPDATE orders SET status = '$status' WHERE id = $order_id")) {
        $message = 'Order status updated successfully';
        $message_type = 'success';
    } else {
        $message = 'Error updating order status';
        $message_type = 'error';
    }
}

$order_query = "SELECT o.*, u.full_name, u.email, u.phone, u.address FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = $order_id";
$order_result = $conn->query($order_query);

if ($order_result->num_rows == 0) {
    header('Location: admin_orders.php');
    exit();
}

$order = $order_result->fetch_assoc();

$items_query = "SELECT oi.*, p.name, p.image FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items = $conn->query($items_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - ShopAway Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <h1>Order Details - #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h1>
                <a href="admin_orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Status Update Section -->
            <div class="status-update-section">
                <h2><i class="fas fa-exchange-alt"></i> Update Order Status</h2>
                
                <div class="current-status-display">
                    <i class="fas fa-info-circle" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <div>
                        <strong>Current Status:</strong>
                        <span class="status-badge status-<?php echo $order['status']; ?>" style="margin-left: 1rem;">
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
                        </span>
                    </div>
                </div>
                
                <!-- Visual Timeline -->
                <div class="status-timeline">
                    <div class="timeline-item <?php echo in_array($order['status'], ['pending', 'processing', 'shipped', 'completed']) ? 'active' : ''; ?> <?php echo $order['status'] == 'pending' ? 'current' : ''; ?>">
                        <div class="timeline-icon">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="timeline-label">Pending</div>
                    </div>
                    
                    <div class="timeline-item <?php echo in_array($order['status'], ['processing', 'shipped', 'completed']) ? 'active' : ''; ?> <?php echo $order['status'] == 'processing' ? 'current' : ''; ?>">
                        <div class="timeline-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="timeline-label">Processing</div>
                    </div>
                    
                    <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'completed']) ? 'active' : ''; ?> <?php echo $order['status'] == 'shipped' ? 'current' : ''; ?>">
                        <div class="timeline-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <div class="timeline-label">Shipped</div>
                    </div>
                    
                    <div class="timeline-item <?php echo $order['status'] == 'completed' ? 'active current' : ''; ?>">
                        <div class="timeline-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <div class="timeline-label">Delivered</div>
                    </div>
                </div>
                
                <!-- Status Update Form -->
                <form method="POST" class="status-update-form">
                    <input type="hidden" name="update_status" value="1">
                    
                    <div class="status-radio-group">
                        <label class="status-radio-label">
                            <input type="radio" name="status" value="pending" <?php echo $order['status'] == 'pending' ? 'checked' : ''; ?>>
                            <div class="status-radio-content">
                                <i class="fas fa-clock"></i> Pending
                            </div>
                        </label>
                        
                        <label class="status-radio-label">
                            <input type="radio" name="status" value="processing" <?php echo $order['status'] == 'processing' ? 'checked' : ''; ?>>
                            <div class="status-radio-content">
                                <i class="fas fa-cog"></i> Processing
                            </div>
                        </label>
                        
                        <label class="status-radio-label">
                            <input type="radio" name="status" value="shipped" <?php echo $order['status'] == 'shipped' ? 'checked' : ''; ?>>
                            <div class="status-radio-content">
                                <i class="fas fa-truck"></i> Shipped
                            </div>
                        </label>
                        
                        <label class="status-radio-label">
                            <input type="radio" name="status" value="completed" <?php echo $order['status'] == 'completed' ? 'checked' : ''; ?>>
                            <div class="status-radio-content">
                                <i class="fas fa-check-circle"></i> Completed
                            </div>
                        </label>
                        
                        <label class="status-radio-label">
                            <input type="radio" name="status" value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'checked' : ''; ?>>
                            <div class="status-radio-content">
                                <i class="fas fa-times-circle"></i> Cancelled
                            </div>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="max-width: 300px;">
                        <i class="fas fa-save"></i> Update Order Status
                    </button>
                </form>
            </div>
            
            <!-- Order Information Grid -->
            <div class="order-details-grid">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fas fa-user"></i> Customer Information</h2>
                    </div>
                    <div class="info-group">
                        <div class="info-item">
                            <strong>Name:</strong>
                            <span><?php echo htmlspecialchars($order['full_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong>
                            <span><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Phone:</strong>
                            <span><?php echo htmlspecialchars($order['phone']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Shipping Address:</strong>
                            <span><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2><i class="fas fa-info-circle"></i> Order Information</h2>
                    </div>
                    <div class="info-group">
                        <div class="info-item">
                            <strong>Order ID:</strong>
                            <span>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Order Date:</strong>
                            <span><?php echo date('F d, Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Status:</strong>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo $status_labels[$order['status']]; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <strong>Total Amount:</strong>
                            <span class="amount-highlight">$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Payment Method:</strong>
                            <span>Cash on Delivery</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Order Items Table -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2><i class="fas fa-box-open"></i> Order Items</h2>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Image</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $subtotal = 0;
                            while($item = $items->fetch_assoc()): 
                                $item_total = $item['price'] * $item['quantity'];
                                $subtotal += $item_total;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td>
                                        <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                                             class="product-thumbnail"
                                             onerror="this.src='images/placeholder.jpg'">
                                    </td>
                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>$<?php echo number_format($item_total, 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right"><strong>Subtotal:</strong></td>
                                <td><strong>$<?php echo number_format($subtotal, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-right"><strong>Shipping:</strong></td>
                                <td><strong>$<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></strong></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="4" class="text-right"><strong>Total:</strong></td>
                                <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <!-- Order Actions -->
            <div class="dashboard-card" style="margin-top: 1.5rem;">
                <div class="info-group" style="padding: 1.5rem;">
                    <div style="display: flex; gap: 1rem; justify-content: center;">
                        <a href="admin_orders.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Orders
                        </a>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fas fa-print"></i> Print Order
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Auto-scroll to success message
        <?php if ($message): ?>
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
        <?php endif; ?>
        
        // Status radio selection helper
        document.querySelectorAll('.status-radio-label').forEach(label => {
            label.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                }
            });
        });
        
        // Confirmation before status change
        document.querySelector('.status-update-form').addEventListener('submit', function(e) {
            const selectedStatus = document.querySelector('input[name="status"]:checked');
            if (selectedStatus) {
                const statusText = selectedStatus.value;
                const confirmation = confirm(`Are you sure you want to change the order status to "${statusText}"?`);
                if (!confirmation) {
                    e.preventDefault();
                }
            }
        });
        
        // Print styling
        window.addEventListener('beforeprint', function() {
            document.querySelector('.admin-sidebar').style.display = 'none';
            document.querySelector('.admin-header').style.display = 'none';
            document.querySelector('.status-update-section').style.display = 'none';
        });
        
        window.addEventListener('afterprint', function() {
            document.querySelector('.admin-sidebar').style.display = 'block';
            document.querySelector('.admin-header').style.display = 'flex';
            document.querySelector('.status-update-section').style.display = 'block';
        });
    </script>
</body>
</html>