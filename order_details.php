<?php

require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($order_id == 0) {
    header('Location: my_orders.php');
    exit();
}

// Handle cancel order
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order'])) {
    $cancel_reason = $conn->real_escape_string($_POST['cancel_reason']);
    
    $update_query = "UPDATE orders SET status = 'cancelled', cancel_reason = '$cancel_reason', 
                    cancelled_by = 'user', cancelled_at = NOW() WHERE id = $order_id AND user_id = $user_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['success_message'] = "Order has been cancelled successfully.";
        header("Location: order_details.php?order_id=$order_id");
        exit();
    } else {
        $_SESSION['error_message'] = "Failed to cancel order. Please try again.";
    }
}

$order_query = "SELECT o.*, u.full_name, u.email, u.phone FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = $order_id AND o.user_id = $user_id";
$order_result = $conn->query($order_query);

if ($order_result->num_rows == 0) {
    header('Location: my_orders.php');
    exit();
}

$order = $order_result->fetch_assoc();

$items_query = "SELECT oi.*, p.name, p.image FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items = $conn->query($items_query);

// Check if return exists for this order
$return_check_query = "SELECT id, status FROM returns WHERE order_id = $order_id AND user_id = $user_id";
$return_check_result = $conn->query($return_check_query);
$has_return_request = $return_check_result->num_rows > 0;
if ($has_return_request) {
    $return_data = $return_check_result->fetch_assoc();
    $return_status = $return_data['status'];
}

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
    <title>Order Details - ShopAway</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cancel-modal, .return-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            resize: vertical;
        }
        .form-group textarea {
            min-height: 100px;
        }
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        .cancel-reason-display {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
        .alert {
            padding: 0.75rem 1rem;
            margin: 0.5rem 0;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .alert-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .alert i {
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php"><h1><i class="fas fa-shopping-bag"></i> ShopAway</h1></a>
            </div>
            
            <div class="nav-links">
                <span class="welcome-user">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="my_orders.php" class="nav-link">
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

    <div class="container order-details-container">
        <a href="my_orders.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>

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

        <div class="order-details-header">
            <div>
                <h1>Order Details</h1>
                <p class="order-id">Order ID: #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                <p class="order-date">Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                <?php if ($order['status'] == 'cancelled' && $order['cancel_reason']): ?>
                    <div class="cancel-reason-display">
                        <strong>Cancellation Reason:</strong>
                        <p><?php echo htmlspecialchars($order['cancel_reason']); ?></p>
                        <?php if ($order['cancelled_by']): ?>
                            <small>Cancelled by: <?php echo ucfirst($order['cancelled_by']); ?> on <?php echo date('d M Y, h:i A', strtotime($order['cancelled_at'])); ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <span class="order-status-large status-<?php echo $order['status']; ?>">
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
            </div>
        </div>

        <div class="order-details-content">
            <div class="order-items-detail">
                <h2><i class="fas fa-box-open"></i> Order Items</h2>
                <?php 
                $subtotal = 0;
                while($item = $items->fetch_assoc()): 
                    $item_total = $item['price'] * $item['quantity'];
                    $subtotal += $item_total;
                ?>
                    <div class="order-item-detail">
                        <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.src='images/placeholder.jpg'">
                        <div class="item-detail-info">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="item-quantity">Quantity: <?php echo $item['quantity']; ?></p>
                            <p class="item-price">Price: ₹<?php echo number_format($item['price'], 2); ?></p>
                        </div>
                        <div class="item-detail-total">
                            <strong>₹<?php echo number_format($item_total, 2); ?></strong>
                        </div>
                    </div>
                <?php endwhile; ?>

                <div class="order-pricing">
                    <div class="pricing-row">
                        <span>Subtotal</span>
                        <span>₹<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="pricing-row">
                        <span>Shipping</span>
                        <span>₹<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></span>
                    </div>
                    <div class="pricing-row total">
                        <strong>Total</strong>
                        <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                    </div>
                </div>
            </div>

            <div class="order-sidebar">
                <div class="order-info-card">
                    <h3><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
                    <div class="info-content">
                        <p><strong><?php echo htmlspecialchars($order['full_name']); ?></strong></p>
                        <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['phone']); ?></p>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($order['email']); ?></p>
                    </div>
                </div>

                <div class="order-info-card">
                    <h3><i class="fas fa-credit-card"></i> Payment Information</h3>
                    <div class="info-content">
                        <p><strong>Payment Method:</strong> Cash on Delivery</p>
                        <p><strong>Payment Status:</strong> 
                            <span class="payment-pending">Pending</span>
                        </p>
                    </div>
                </div>

                <div class="order-actions-card">
                    <a href="order_tracking.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-full">
                        <i class="fas fa-map-marker-alt"></i> Track Order
                    </a>
                    <a href="invoice.php?order_id=<?php echo $order['id']; ?>" class="btn btn-secondary btn-full">
                        <i class="fas fa-file-pdf"></i> Download Invoice
                    </a>
                    
                    <?php if (in_array($order['status'], ['pending', 'processing'])): ?>
                        <button onclick="openCancelModal()" class="btn btn-danger btn-full">
                            <i class="fas fa-times"></i> Cancel Order
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($order['status'] == 'completed'): ?>
                        <?php if ($has_return_request): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> 
                                Return request submitted. Status: 
                                <strong><?php echo ucfirst($return_status); ?></strong>
                            </div>
                        <?php else: ?>
                            <button onclick="openReturnModal()" class="btn btn-warning btn-full">
                                <i class="fas fa-undo"></i> Return Order
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Order Modal -->
    <div id="cancelModal" class="cancel-modal">
        <div class="modal-content">
            <h2>Cancel Order</h2>
            <p>Are you sure you want to cancel this order? Please provide a reason for cancellation.</p>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="cancel_reason">Reason for Cancellation:</label>
                    <textarea id="cancel_reason" name="cancel_reason" required placeholder="Please provide your reason for cancelling this order..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeCancelModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="cancel_order" class="btn btn-danger">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Return Order Modal -->
    <div id="returnModal" class="return-modal">
        <div class="modal-content">
            <h2>Return Order</h2>
            <p>Please provide details for returning this order.</p>
            <form method="POST" action="process_return.php">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <div class="form-group">
                    <label for="return_reason">Reason for Return:</label>
                    <select id="return_reason" name="return_reason" required>
                        <option value="">Select a reason</option>
                        <option value="defective">Defective Product</option>
                        <option value="wrong_item">Wrong Item Received</option>
                        <option value="not_as_described">Not as Described</option>
                        <option value="changed_mind">Changed Mind</option>
                        <option value="better_price">Found Better Price</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="return_details">Additional Details:</label>
                    <textarea id="return_details" name="return_details" placeholder="Please provide additional details about your return..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" onclick="closeReturnModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-warning">Submit Return Request</button>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 ShopAway. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function openCancelModal() {
            document.getElementById('cancelModal').style.display = 'flex';
        }
        
        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
        }
        
        function openReturnModal() {
            document.getElementById('returnModal').style.display = 'flex';
        }
        
        function closeReturnModal() {
            document.getElementById('returnModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const cancelModal = document.getElementById('cancelModal');
            const returnModal = document.getElementById('returnModal');
            
            if (event.target == cancelModal) {
                closeCancelModal();
            }
            if (event.target == returnModal) {
                closeReturnModal();
            }
        }
    </script>
</body>
</html>