<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT c.*, p.name, p.price, p.image, p.stock, (c.quantity * p.price) as subtotal 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = $user_id";
$cart_items = $conn->query($sql);

$total = 0;
$cart_count = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - ShopAway</title>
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
                <a href="cart.php" class="cart-icon active">
                    <i class="fas fa-shopping-cart"></i>
                </a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container cart-container">
        <h1 class="page-title"><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
        
        <?php if ($cart_items->num_rows > 0): ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php while($item = $cart_items->fetch_assoc()): 
                        $total += $item['subtotal'];
                        $cart_count += $item['quantity'];
                    ?>
                        <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>">
                            <div class="cart-item-image">
                                <img src="images/<?php echo htmlspecialchars($item['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     onerror="this.src='images/placeholder.jpg'">
                            </div>
                            
                            <div class="cart-item-details">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="cart-item-price">$<?php echo number_format($item['price'], 2); ?></p>
                            </div>
                            
                            <div class="cart-item-quantity">
                                <button class="qty-btn" onclick="updateCartQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>, <?php echo $item['stock']; ?>)">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" value="<?php echo $item['quantity']; ?>" readonly>
                                <button class="qty-btn" onclick="updateCartQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>, <?php echo $item['stock']; ?>)">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            
                            <div class="cart-item-subtotal">
                                <p>$<?php echo number_format($item['subtotal'], 2); ?></p>
                            </div>
                            
                            <button class="cart-item-remove" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="cart-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-row">
                        <span>Subtotal (<?php echo $cart_count; ?> items)</span>
                        <span id="cart-subtotal">$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>\$10.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="cart-total">$<?php echo number_format($total + 10, 2); ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-checkout">Proceed to Checkout</a>
                    <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Add some products to get started!</p>
                <a href="index.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 ShopAway. All rights reserved.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>