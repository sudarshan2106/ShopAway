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

// Handle return request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['return_order'])) {
    $return_reason = $conn->real_escape_string($_POST['return_reason']);
    $return_details = $conn->real_escape_string($_POST['return_details']);
    
    $insert_query = "INSERT INTO returns (order_id, user_id, return_reason, return_details, status, created_at) 
                    VALUES ($order_id, $user_id, '$return_reason', '$return_details', 'pending', NOW())";
    
    if ($conn->query($insert_query)) {
        $_SESSION['success_message'] = "Return request submitted successfully.";
        header("Location: order_tracking.php?order_id=$order_id");
        exit();
    } else {
        $_SESSION['error_message'] = "Failed to submit return request. Please try again.";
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

// Check if return already exists
$return_query = $conn->query("SELECT * FROM returns WHERE order_id = $order_id");
$return_exists = $return_query->num_rows > 0;
$return_data = $return_exists ? $return_query->fetch_assoc() : null;

$items_query = "SELECT oi.*, p.name, p.image FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = $order_id";
$items = $conn->query($items_query);

$tracking_steps = [
    'pending' => [
        'title' => 'Order Placed',
        'description' => 'Your order has been placed successfully',
        'icon' => 'fa-check-circle',
        'active' => true
    ],
    'processing' => [
        'title' => 'Processing',
        'description' => 'Your order is being prepared',
        'icon' => 'fa-cog',
        'active' => in_array($order['status'], ['processing', 'shipped', 'completed'])
    ],
    'shipped' => [
        'title' => 'Shipped',
        'description' => 'Your order is on the way',
        'icon' => 'fa-truck',
        'active' => in_array($order['status'], ['shipped', 'completed'])
    ],
    'completed' => [
        'title' => 'Delivered',
        'description' => 'Your order has been delivered',
        'icon' => 'fa-home',
        'active' => $order['status'] == 'completed'
    ]
];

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
    <title>Track Order - ShopAway</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .return-modal {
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
        .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        .return-status {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        .return-status.approved {
            background: #d1ecf1;
            border-color: #bee5eb;
        }
        .return-status.rejected {
            background: #f8d7da;
            border-color: #f5c6cb;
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

    <div class="container tracking-container">
        <div class="tracking-header">
            <a href="my_orders.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
            <h1>Track Your Order</h1>
            <p class="order-id">Order ID: #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <?php if ($order['status'] == 'cancelled'): ?>
            <div class="alert alert-error">
                <i class="fas fa-times-circle"></i>
                <div>
                    <strong>Order Cancelled</strong>
                    <p>This order has been cancelled. If you have any questions, please contact support.</p>
                    <?php if ($order['cancel_reason']): ?>
                        <p><strong>Reason:</strong> <?php echo htmlspecialchars($order['cancel_reason']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php if ($return_exists): ?>
                <div class="return-status <?php echo $return_data['status']; ?>">
                    <h4><i class="fas fa-undo"></i> Return Request <?php echo ucfirst($return_data['status']); ?></h4>
                    <p><strong>Reason:</strong> <?php echo htmlspecialchars($return_data['return_reason']); ?></p>
                    <?php if ($return_data['return_details']): ?>
                        <p><strong>Details:</strong> <?php echo htmlspecialchars($return_data['return_details']); ?></p>
                    <?php endif; ?>
                    <?php if ($return_data['admin_notes']): ?>
                        <p><strong>Admin Notes:</strong> <?php echo htmlspecialchars($return_data['admin_notes']); ?></p>
                    <?php endif; ?>
                    <p><strong>Submitted:</strong> <?php echo date('d M Y, h:i A', strtotime($return_data['created_at'])); ?></p>
                </div>
            <?php endif; ?>

            <div class="tracking-timeline">
                <?php 
                $step_count = 0;
                $total_steps = count($tracking_steps);
                foreach ($tracking_steps as $key => $step): 
                    $step_count++;
                    $is_current = ($order['status'] == $key);
                ?>
                    <div class="timeline-step <?php echo $step['active'] ? 'active' : ''; ?> <?php echo $is_current ? 'current' : ''; ?>">
                        <div class="timeline-icon">
                            <i class="fas <?php echo $step['icon']; ?>"></i>
                        </div>
                        <div class="timeline-content">
                            <h3><?php echo $step['title']; ?></h3>
                            <p><?php echo $step['description']; ?></p>
                            <?php if ($is_current): ?>
                                <span class="current-status">Current Status</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($step_count < $total_steps): ?>
                            <div class="timeline-line <?php echo $step['active'] ? 'active' : ''; ?>"></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="expected-delivery">
                <i class="fas fa-calendar-check"></i>
                <div>
                    <h4>Expected Delivery</h4>
                    <p>
                        <?php 
                        $expected_date = date('d M Y', strtotime($order['created_at'] . ' +5 days'));
                        echo $expected_date;
                        ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <div class="tracking-details-grid">
            <div class="tracking-card">
                <h3><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
                <div class="address-info">
                    <p><strong><?php echo htmlspecialchars($order['full_name']); ?></strong></p>
                    <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['phone']); ?></p>
                </div>
            </div>

            <div class="tracking-card">
                <h3><i class="fas fa-info-circle"></i> Order Summary</h3>
                <div class="order-summary-info">
                    <div class="summary-item">
                        <span>Order Date</span>
                        <strong><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Order Total</span>
                        <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                    </div>
                    <div class="summary-item">
                        <span>Payment Method</span>
                        <strong>Cash on Delivery</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="order-items-section">
            <h2><i class="fas fa-box-open"></i> Order Items (<?php echo $items->num_rows; ?>)</h2>
            <div class="tracking-items-list">
                <?php while($item = $items->fetch_assoc()): ?>
                    <div class="tracking-item">
                        <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.src='images/placeholder.jpg'">
                        <div class="tracking-item-info">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p>Quantity: <?php echo $item['quantity']; ?></p>
                            <p class="item-price">₹<?php echo number_format($item['price'], 2); ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <?php if ($order['status'] == 'completed' && !$return_exists): ?>
            <div class="tracking-actions">
                <button onclick="openReturnModal()" class="btn btn-warning btn-large">
                    <i class="fas fa-undo"></i> Request Return
                </button>
            </div>
        <?php endif; ?>

        <div class="tracking-help">
            <i class="fas fa-question-circle"></i>
            <div>
                <h4>Need Help?</h4>
                <p>Contact our support team for any queries about your order</p>
                <a href="mailto:support@shopaway.com" class="btn btn-secondary">
                    <i class="fas fa-envelope"></i> Contact Support
                </a>
            </div>
        </div>
    </div>

    <!-- Return Order Modal -->
    <div id="returnModal" class="return-modal">
        <div class="modal-content">
            <h2>Return Order</h2>
            <p>Please provide details for returning this order.</p>
            <form method="POST" action="">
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
                    <button type="submit" name="return_order" class="btn btn-warning">Submit Return Request</button>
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
        function openReturnModal() {
            document.getElementById('returnModal').style.display = 'flex';
        }
        
        function closeReturnModal() {
            document.getElementById('returnModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const returnModal = document.getElementById('returnModal');
            if (event.target == returnModal) {
                closeReturnModal();
            }
        }
    </script>
</body>
</html>