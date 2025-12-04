<?php
require_once 'config.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id == 0) {
    header('Location: index.php');
    exit();
}

$sql = "SELECT p.*, c.name as category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = $product_id";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$product = $result->fetch_assoc();

$recommendations_sql = "SELECT * FROM products 
                        WHERE category_id = {$product['category_id']} 
                        AND id != $product_id 
                        ORDER BY RAND() 
                        LIMIT 4";
$recommendations = $conn->query($recommendations_sql);

$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $cart_result = $conn->query("SELECT SUM(quantity) as count FROM cart WHERE user_id = $user_id");
    $cart_data = $cart_result->fetch_assoc();
    $cart_count = $cart_data['count'] ? $cart_data['count'] : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - ShopAway</title>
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
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="welcome-user">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-badge"><?php echo $cart_count; ?></span>
                    </a>
                    <a href="logout.php" class="btn btn-secondary">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="register.php" class="btn btn-secondary">Register</a>
                <?php endif; ?>
                <a href="admin_login.php" class="btn btn-admin">Admin</a>
            </div>
        </div>
    </nav>

    <div class="container product-detail-container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Products</a>
        
        <div class="product-detail">
            <div class="product-detail-image">
                <img src="images/<?php echo htmlspecialchars($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     onerror="this.src='images/placeholder.jpg'">
            </div>
            
            <div class="product-detail-info">
                <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                <h1 class="product-detail-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                <p class="product-detail-description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <div class="product-detail-price">
                    <span class="price-label">Price:</span>
                    <span class="price-value">$<?php echo number_format($product['price'], 2); ?></span>
                </div>
                
                <div class="product-detail-stock">
                    <?php if($product['stock'] > 0): ?>
                        <span class="stock-available"><i class="fas fa-check-circle"></i> In Stock (<?php echo $product['stock']; ?> available)</span>
                    <?php else: ?>
                        <span class="stock-unavailable"><i class="fas fa-times-circle"></i> Out of Stock</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($product['stock'] > 0): ?>
                    <div class="product-actions">
                        <div class="quantity-selector">
                            <button class="qty-btn" onclick="decrementQty()"><i class="fas fa-minus"></i></button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            <button class="qty-btn" onclick="incrementQty(<?php echo $product['stock']; ?>)"><i class="fas fa-plus"></i></button>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-add-cart">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-add-cart">
                                <i class="fas fa-sign-in-alt"></i> Login to Purchase
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div id="cart-message" class="cart-message"></div>
            </div>
        </div>
        
        <?php if ($recommendations->num_rows > 0): ?>
            <div class="recommendations-section">
                <h2>You May Also Like</h2>
                <div class="products-grid">
                    <?php while($rec = $recommendations->fetch_assoc()): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="images/<?php echo htmlspecialchars($rec['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($rec['name']); ?>"
                                     onerror="this.src='images/placeholder.jpg'">
                                <div class="product-overlay">
                                    <a href="product_detail.php?id=<?php echo $rec['id']; ?>" class="btn btn-view">View Details</a>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-title"><?php echo htmlspecialchars($rec['name']); ?></h3>
                                <div class="product-footer">
                                    <span class="product-price">$<?php echo number_format($rec['price'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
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