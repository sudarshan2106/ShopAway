<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$user_result = $conn->query("SELECT * FROM users WHERE id = $user_id");
$user = $user_result->fetch_assoc();

$cart_query = "SELECT c.*, p.name, p.price, p.image, p.stock, (c.quantity * p.price) as subtotal 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = $user_id";
$cart_items = $conn->query($cart_query);

if ($cart_items->num_rows == 0) {
    header('Location: cart.php');
    exit();
}

$total = 0;
$items = [];
while($item = $cart_items->fetch_assoc()) {
    $total += $item['subtotal'];
    $items[] = $item;
}

$cart_items->data_seek(0);

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $address = $conn->real_escape_string($_POST['address']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    
    $conn->begin_transaction();
    
    try {
        $order_sql = "INSERT INTO orders (user_id, total_amount, shipping_address, status) 
                      VALUES ($user_id, " . ($total + 10) . ", '$address', 'pending')";
        $conn->query($order_sql);
        $order_id = $conn->insert_id;
        
        foreach($items as $item) {
            $product_id = $item['product_id'];
            $quantity = $item['quantity'];
            $price = $item['price'];
            
            $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                               VALUES ($order_id, $product_id, $quantity, $price)";
            $conn->query($order_item_sql);
            
            $update_stock = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id";
            $conn->query($update_stock);
        }
        
        $clear_cart = "DELETE FROM cart WHERE user_id = $user_id";
        $conn->query($clear_cart);
        
        $conn->commit();
        
        header('Location: order_success.php?order_id=' . $order_id);
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $message = 'Order failed. Please try again.';
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ShopAway</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php"><h1><i class="fas fa-shopping-bag"></i> ShopAway</h1></a>
            </div>
        </div>
    </nav>

    <div class="container checkout-container">
        <h1 class="page-title"><i class="fas fa-credit-card"></i> Checkout</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="checkout-layout">
            <div class="checkout-form">
                <form method="POST" action="">
                    <h2>Shipping Information</h2>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Shipping Address *</label>
                        <textarea id="address" name="address" rows="4" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <h2>Payment Method</h2>
                    
                    <div class="payment-methods">
                        <label class="payment-method">
                            <input type="radio" name="payment_method" value="cash_on_delivery" checked>
                            <div class="payment-option">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Cash on Delivery</span>
                            </div>
                        </label>
                        
                        <label class="payment-method">
                            <input type="radio" name="payment_method" value="credit_card">
                            <div class="payment-option">
                                <i class="fas fa-credit-card"></i>
                                <span>Credit Card</span>
                            </div>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-checkout btn-full">Place Order</button>
                </form>
            </div>
            
            <div class="checkout-summary">
                <h2>Order Summary</h2>
                
                <div class="order-items">
                    <?php foreach($items as $item): ?>
                        <div class="order-item">
                            <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='images/placeholder.jpg'">
                            <div class="order-item-details">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <p>Qty: <?php echo $item['quantity']; ?> x $<?php echo number_format($item['price'], 2); ?></p>
                            </div>
                            <div class="order-item-price">
                                $<?php echo number_format($item['subtotal'], 2); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-totals">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>\$10.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>$<?php echo number_format($total + 10, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 ShopAway. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>