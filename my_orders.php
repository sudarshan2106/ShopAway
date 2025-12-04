<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT * FROM orders WHERE user_id = $user_id";

if ($status_filter) {
    $status_filter = $conn->real_escape_string($status_filter);
    $sql .= " AND status = '$status_filter'";
}

$sql .= " ORDER BY created_at DESC";
$orders = $conn->query($sql);

$cart_count = 0;
$cart_result = $conn->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
$cart_data = $cart_result->fetch_assoc();
$cart_count = $cart_data['count'] ? $cart_data['count'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - ShopAway</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php"><h1><i class="fas fa-shopping-bag"></i> ShopAway</h1></a>
            </div>
            
            <div class="nav-links">
                <span class="welcome-user">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="my_orders.php" class="nav-link active">
                    <i class="fas fa-box"></i> My Orders
                </a>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                </a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-orders-container">
        <h1 class="page-title"><i class="fas fa-box"></i> My Orders</h1>
        
        <div class="orders-filter">
            <a href="my_orders.php" class="filter-btn <?php echo !$status_filter ? 'active' : ''; ?>">
                All Orders
            </a>
            <a href="my_orders.php?status=pending" class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Pending
            </a>
            <a href="my_orders.php?status=processing" class="filter-btn <?php echo $status_filter == 'processing' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Processing
            </a>
            <a href="my_orders.php?status=shipped" class="filter-btn <?php echo $status_filter == 'shipped' ? 'active' : ''; ?>">
                <i class="fas fa-truck"></i> Shipped
            </a>
            <a href="my_orders.php?status=completed" class="filter-btn <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Delivered
            </a>
            <a href="my_orders.php?status=cancelled" class="filter-btn <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">
                <i class="fas fa-times-circle"></i> Cancelled
            </a>
        </div>

        <?php if ($orders->num_rows > 0): ?>
            <div class="orders-list">
                <?php while($order = $orders->fetch_assoc()): 
                    $order_items = $conn->query("SELECT oi.*, p.name, p.image FROM order_items oi 
                                                 JOIN products p ON oi.product_id = p.id 
                                                 WHERE oi.order_id = {$order['id']}");
                    $item_count = $order_items->num_rows;
                ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info-left">
                                <h3>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                                <p class="order-date">
                                    <i class="fas fa-calendar"></i> 
                                    Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                                </p>
                            </div>
                            <div class="order-info-right">
                                <span class="order-status status-<?php echo $order['status']; ?>">
                                    <?php 
                                    $status_text = [
                                        'pending' => 'Order Placed',
                                        'processing' => 'Processing',
                                        'shipped' => 'Shipped',
                                        'completed' => 'Delivered',
                                        'cancelled' => 'Cancelled'
                                    ];
                                    echo $status_text[$order['status']];
                                    ?>
                                </span>
                                <p class="order-total">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                        </div>

                        <div class="order-items-preview">
                            <?php 
                            $preview_count = 0;
                            while($item = $order_items->fetch_assoc()): 
                                if ($preview_count < 3):
                            ?>
                                <div class="order-item-preview">
                                    <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         onerror="this.src='images/placeholder.jpg'">
                                    <div class="item-preview-info">
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <p>Qty: <?php echo $item['quantity']; ?> × ₹<?php echo number_format($item['price'], 2); ?></p>
                                    </div>
                                </div>
                            <?php 
                                    $preview_count++;
                                endif;
                            endwhile; 
                            if ($item_count > 3): ?>
                                <div class="more-items">+<?php echo $item_count - 3; ?> more items</div>
                            <?php endif; ?>
                        </div>

                        <div class="order-actions">
                            <a href="order_tracking.php?order_id=<?php echo $order['id']; ?>" class="btn btn-track">
                                <i class="fas fa-map-marker-alt"></i> Track Order
                            </a>
                            <a href="order_details.php?order_id=<?php echo $order['id']; ?>" class="btn btn-view">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-orders">
                <i class="fas fa-box-open"></i>
                <h2>No Orders Found</h2>
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 ShopAway. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>