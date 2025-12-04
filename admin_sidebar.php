<?php
// admin_sidebar.php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get counts for badges
$pending_orders_count = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$pending_returns_count = $conn->query("SELECT COUNT(*) as count FROM returns WHERE status = 'pending'")->fetch_assoc()['count'];
$low_stock_count = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock < 10")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - ShopAway</title>
    <link rel="stylesheet" href="admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 2rem 1.5rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.1);
        }

        .sidebar-header h2 {
            margin: 0 0 0.5rem 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .sidebar-header p {
            margin: 0;
            opacity: 0.8;
            font-size: 0.9rem;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            border-left: 4px solid transparent;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: rgba(255,255,255,0.3);
        }

        .nav-item.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left-color: #fff;
            font-weight: 600;
        }

        .nav-item i {
            width: 20px;
            margin-right: 1rem;
            font-size: 1.1rem;
        }

        .nav-badge {
            background: #e74c3c;
            color: white;
            border-radius: 20px;
            padding: 0.25rem 0.5rem;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: auto;
            min-width: 20px;
            text-align: center;
        }

        .nav-badge.warning {
            background: #f39c12;
        }

        .nav-badge.success {
            background: #27ae60;
        }

        .nav-item.logout {
            margin-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 1.5rem;
            color: rgba(255,255,255,0.7);
        }

        .nav-item.logout:hover {
            color: #e74c3c;
        }

        .sidebar-footer {
            padding: 1.5rem;
            text-align: center;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: auto;
            font-size: 0.8rem;
            opacity: 0.7;
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 70px;
                overflow: visible;
            }

            .sidebar-header h2,
            .sidebar-header p,
            .nav-item span:not(.nav-badge) {
                display: none;
            }

            .nav-item {
                justify-content: center;
                padding: 1rem;
            }

            .nav-item i {
                margin-right: 0;
                font-size: 1.3rem;
            }

            .nav-badge {
                position: absolute;
                top: 8px;
                right: 8px;
                transform: scale(0.8);
            }
        }

        /* Scrollbar styling */
        .admin-sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .admin-sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .admin-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .admin-sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
    </style>
</head>
<body>
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-shopping-bag"></i> ShopAway</h2>
            <p>Admin Panel</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="admin_dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="admin_products.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_products.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i>
                <span>Products</span>
                <?php if ($low_stock_count > 0): ?>
                    <span class="nav-badge warning"><?php echo $low_stock_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="admin_orders.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_orders.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
                <?php if ($pending_orders_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_orders_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="admin_returns.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_returns.php' ? 'active' : ''; ?>">
                <i class="fas fa-undo"></i>
                <span>Returns</span>
                <?php if ($pending_returns_count > 0): ?>
                    <span class="nav-badge warning"><?php echo $pending_returns_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="admin_users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            
            <a href="admin_categories.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_categories.php' ? 'active' : ''; ?>">
                <i class="fas fa-tags"></i>
                <span>Categories</span>
            </a>
            
            <a href="admin_reviews.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_reviews.php' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
            </a>
            
            <a href="admin_settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'admin_settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            
            <div style="margin: 1rem 1.5rem; height: 1px; background: rgba(255,255,255,0.1);"></div>
            
            <a href="index.php" class="nav-item">
                <i class="fas fa-globe"></i>
                <span>View Store</span>
            </a>
            
            <a href="admin_logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <p>ShopAway Admin v1.0</p>
            <p>&copy; 2024 All rights reserved</p>
        </div>
    </aside>

    <script>
        // Mobile sidebar toggle (you can add a toggle button in your main content)
        function toggleSidebar() {
            const sidebar = document.querySelector('.admin-sidebar');
            sidebar.classList.toggle('mobile-open');
        }

        // Auto-hide badges when zero
        document.addEventListener('DOMContentLoaded', function() {
            const badges = document.querySelectorAll('.nav-badge');
            badges.forEach(badge => {
                if (badge.textContent === '0') {
                    badge.style.display = 'none';
                }
            });
        });

        // Active state management
        const currentPage = '<?php echo basename($_SERVER['PHP_SELF']); ?>';
        const navItems = document.querySelectorAll('.nav-item');
        
        navItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>