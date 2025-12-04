<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    
    if ($conn->query("INSERT INTO categories (name, description) VALUES ('$name', '$description')")) {
        $message = 'Category added successfully';
        $message_type = 'success';
    } else {
        $message = 'Error adding category';
        $message_type = 'error';
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM categories WHERE id = $id")) {
        $message = 'Category deleted successfully';
        $message_type = 'success';
    } else {
        $message = 'Error deleting category';
        $message_type = 'error';
    }
}

$categories_query = "SELECT c.*, COUNT(p.id) as product_count FROM categories c 
                     LEFT JOIN products p ON c.id = p.category_id 
                     GROUP BY c.id ORDER BY c.created_at DESC";
$categories = $conn->query($categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management - ShopAway Admin</title>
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
                <a href="admin_orders.php" class="nav-item">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="admin_categories.php" class="nav-item active">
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
                <h1>Categories Management</h1>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="dashboard-row">
                <div class="dashboard-col-8">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-list"></i> All Categories</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Products</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($categories->num_rows > 0): ?>
                                        <?php while($category = $categories->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $category['id']; ?></td>
                                                <td><?php echo htmlspecialchars($category['name']); ?></td>
                                                <td><?php echo htmlspecialchars($category['description']); ?></td>
                                                <td><?php echo $category['product_count']; ?></td>
                                                <td><?php echo date('M d, Y', strtotime($category['created_at'])); ?></td>
                                                <td class="actions">
                                                    <a href="admin_categories.php?delete=<?php echo $category['id']; ?>" 
                                                       class="btn-icon btn-delete" 
                                                       onclick="return confirm('Are you sure? This will affect related products.')"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No categories found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="dashboard-col-4">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h2><i class="fas fa-plus"></i> Add New Category</h2>
                        </div>
                        <form method="POST" class="category-form">
                            <div class="form-group">
                                <label for="name">Category Name *</label>
                                <input type="text" id="name" name="name" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea id="description" name="description" rows="4"></textarea>
                            </div>
                            
                            <button type="submit" name="add_category" class="btn btn-primary btn-full">
                                <i class="fas fa-plus"></i> Add Category
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>