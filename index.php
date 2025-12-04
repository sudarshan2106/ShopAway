<?php
require_once 'config.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';

$sql = "SELECT p.*, c.name as category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";

if ($search) {
    $search = $conn->real_escape_string($search);
    $sql .= " AND (p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

if ($category) {
    $category = $conn->real_escape_string($category);
    $sql .= " AND c.name = '$category'";
}

$sql .= " ORDER BY p.created_at DESC";
$products = $conn->query($sql);

$categories_query = $conn->query("SELECT * FROM categories");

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
    <title>ShopAway - Your Online Shopping Destination</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <h1><i class="fas fa-shopping-bag"></i> ShopAway</h1>
            </div>
            
            <div class="nav-search">
                <form action="index.php" method="GET" class="search-form">
                    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>
            
            <div class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="welcome-user">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="my_orders.php" class="nav-link">
                        <i class="fas fa-box"></i> My Orders
                    </a>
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

    <div class="hero-section">
        <div class="container">
            <h2 class="hero-title">Welcome to ShopAway</h2>
            <p class="hero-subtitle">Discover amazing products at unbeatable prices</p>
        </div>
    </div>

    <div class="container">
        <div class="categories-filter">
            <h3>Categories</h3>
            <div class="category-buttons">
                <a href="index.php" class="category-btn <?php echo !$category ? 'active' : ''; ?>">All</a>
                <?php while($cat = $categories_query->fetch_assoc()): ?>
                    <a href="index.php?category=<?php echo urlencode($cat['name']); ?>" 
                       class="category-btn <?php echo $category == $cat['name'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="products-grid">
            <?php if ($products->num_rows > 0): ?>
                <?php while($product = $products->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="images/<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 onerror="this.src='images/placeholder.jpg'">
                            <div class="product-overlay">
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-view">View Details</a>
                            </div>
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-description"><?php echo substr(htmlspecialchars($product['description']), 0, 80); ?>...</p>
                            <div class="product-footer">
                                <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                                <span class="product-stock">
                                    <?php if($product['stock'] > 0): ?>
                                        <i class="fas fa-check-circle"></i> In Stock
                                    <?php else: ?>
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <p>No products found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 ShopAway. All rights reserved.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>