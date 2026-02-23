<?php
require_once 'config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = '';
$error = '';

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id = (int)$_GET['delete_user'];
    
    // Don't allow deleting own account
    if ($user_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $message = "User deleted successfully";
        } else {
            $error = "Failed to delete user";
        }
    } else {
        $error = "You cannot delete your own account";
    }
}

// Handle product deletion
if (isset($_GET['delete_product'])) {
    $product_id = (int)$_GET['delete_product'];
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$product_id])) {
        $message = "Product deleted successfully";
    } else {
        $error = "Failed to delete product";
    }
}

// Handle user type update
if (isset($_POST['update_user_type'])) {
    $user_id = (int)$_POST['user_id'];
    $new_type = $_POST['user_type'];
    
    if ($user_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("UPDATE users SET user_type = ? WHERE id = ?");
        if ($stmt->execute([$new_type, $user_id])) {
            $message = "User type updated successfully";
        } else {
            $error = "Failed to update user type";
        }
    } else {
        $error = "You cannot change your own user type";
    }
}

// Handle product status update
if (isset($_POST['update_product_status'])) {
    $product_id = (int)$_POST['product_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id = ?");
    if ($stmt->execute([$new_status, $product_id])) {
        $message = "Product status updated successfully";
    } else {
        $error = "Failed to update product status";
    }
}

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Fetch all products with seller info
$products = $pdo->query("SELECT p.*, u.username as seller_name, u.email as seller_email 
                         FROM products p 
                         JOIN users u ON p.seller_id = u.id 
                         ORDER BY p.created_at DESC")->fetchAll();

// Fetch dashboard statistics
$total_users = count($users);
$total_products = count($products);
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .admin-sidebar {
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .admin-sidebar h3 {
            color: var(--primary);
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--accent);
        }
        
        .admin-menu {
            list-style: none;
        }
        
        .admin-menu li {
            margin-bottom: 0.8rem;
        }
        
        .admin-menu a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1rem;
            background-color: #f8f9fa;
            border-radius: 8px;
            color: var(--primary);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .admin-menu a:hover,
        .admin-menu a.active {
            background-color: var(--primary);
            color: white;
        }
        
        .admin-menu a span {
            font-size: 1.2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 0.3rem;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 2rem 0 1.5rem;
        }
        
        .section-title h2 {
            color: var(--primary);
        }
        
        .action-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-admin { background: #ffd700; color: #000; }
        .badge-seller { background: #87ceeb; color: #000; }
        .badge-buyer { background: #98fb98; color: #000; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }
        
        @media (max-width: 768px) {
            .admin-wrapper {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                position: static;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <h1>Thrift <span>Hub</span></h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="browse.php">Browse</a></li>
                    <li><a href="cart.php">Cart</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="welcome-section">
        <div class="container">
            <h2>Admin Dashboard</h2>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! Manage your marketplace</p>
        </div>
    </section>

    <main class="container">
        <?php if($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="admin-wrapper">
            <aside class="admin-sidebar">
                <h3>Admin Menu</h3>
                <ul class="admin-menu">
                    <li><a href="#overview" onclick="showSection('overview')" class="active"><span>📊</span> Overview</a></li>
                    <li><a href="#users" onclick="showSection('users')"><span>👥</span> Manage Users</a></li>
                    <li><a href="#products" onclick="showSection('products')"><span>📦</span> Manage Products</a></li>
                    <li><a href="#orders" onclick="showSection('orders')"><span>🛍️</span> Orders</a></li>
                    <li><a href="#reports" onclick="showSection('reports')"><span>📈</span> Reports</a></li>
                    <li><a href="#settings" onclick="showSection('settings')"><span>⚙️</span> Settings</a></li>
                </ul>
            </aside>

            <div class="admin-content">
                <!-- Overview Section -->
                <div id="overview-section" class="admin-section">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">👥</div>
                            <div class="stat-value"><?php echo $total_users; ?></div>
                            <div class="stat-label">Total Users</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">📦</div>
                            <div class="stat-value"><?php echo $total_products; ?></div>
                            <div class="stat-label">Total Products</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">🛍️</div>
                            <div class="stat-value"><?php echo $total_orders; ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">⏳</div>
                            <div class="stat-value"><?php echo $pending_orders; ?></div>
                            <div class="stat-label">Pending Orders</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">💰</div>
                            <div class="stat-value">Rs <?php echo number_format($total_revenue ?: 0, 2); ?></div>
                            <div class="stat-label">Total Revenue</div>
                        </div>
                    </div>

                    <div class="section-title">
                        <h2>Recent Users</h2>
                        <a href="#" onclick="showSection('users')" style="color: var(--accent);">View All →</a>
                    </div>
                    
                    <div class="dashboard-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Type</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach(array_slice($users, 0, 5) as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><span class="action-badge badge-<?php echo $user['user_type']; ?>"><?php echo ucfirst($user['user_type']); ?></span></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="section-title">
                        <h2>Recent Products</h2>
                        <a href="#" onclick="showSection('products')" style="color: var(--accent);">View All →</a>
                    </div>
                    
                    <div class="dashboard-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Seller</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach(array_slice($products, 0, 5) as $product): ?>
                                <tr>
                                    <td>#<?php echo $product['id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['title']); ?></td>
                                    <td><?php echo htmlspecialchars($product['seller_name']); ?></td>
                                    <td>Rs <?php echo number_format($product['price'], 2); ?></td>
                                    <td><span class="status-badge status-<?php echo $product['status']; ?>"><?php echo ucfirst($product['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Users Management Section -->
                <div id="users-section" class="admin-section" style="display: none;">
                    <div class="section-title">
                        <h2>Manage Users</h2>
                        <button class="add-product-btn" onclick="openUserModal()">+ Add New User</button>
                    </div>
                    
                    <div class="dashboard-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Type</th>
                                    <th>Joined</th>
                                    <th>Products</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): 
                                    // Count user's products
                                    $productCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
                                    $productCount->execute([$user['id']]);
                                    $userProducts = $productCount->fetchColumn();
                                ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <select name="user_type" onchange="this.form.submit()" style="padding: 0.3rem; border-radius: 4px;">
                                                <option value="buyer" <?php echo $user['user_type'] == 'buyer' ? 'selected' : ''; ?>>Buyer</option>
                                                <option value="seller" <?php echo $user['user_type'] == 'seller' ? 'selected' : ''; ?>>Seller</option>
                                                <option value="admin" <?php echo $user['user_type'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                            <input type="hidden" name="update_user_type" value="1">
                                        </form>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td><?php echo $userProducts; ?></td>
                                    <td>
                                        <a href="#" onclick="editUser(<?php echo $user['id']; ?>)" class="action-btn btn-edit">Edit</a>
                                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete_user=<?php echo $user['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Products Management Section -->
                <div id="products-section" class="admin-section" style="display: none;">
                    <div class="section-title">
                        <h2>Manage Products</h2>
                    </div>
                    
                    <div class="dashboard-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Seller</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Added</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($products as $product): ?>
                                <tr>
                                    <td>#<?php echo $product['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($product['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($product['seller_name']); ?><br><small><?php echo $product['seller_email']; ?></small></td>
                                    <td><?php echo $product['category']; ?></td>
                                    <td><strong style="color: var(--accent);">Rs <?php echo number_format($product['price'], 2); ?></strong></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" style="padding: 0.3rem; border-radius: 4px;">
                                                <option value="available" <?php echo $product['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="sold" <?php echo $product['status'] == 'sold' ? 'selected' : ''; ?>>Sold</option>
                                            </select>
                                            <input type="hidden" name="update_product_status" value="1">
                                        </form>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                    <td>
                                        <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="action-btn btn-edit">Edit</a>
                                        <a href="?delete_product=<?php echo $product['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Orders Section -->
                <div id="orders-section" class="admin-section" style="display: none;">
                    <div class="section-title">
                        <h2>Manage Orders</h2>
                    </div>
                    
                    <?php
                    $orders = $pdo->query("
                        SELECT o.*, u.username, u.email,
                        (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                        FROM orders o
                        JOIN users u ON o.user_id = u.id
                        ORDER BY o.order_date DESC
                    ")->fetchAll();
                    ?>
                    
                    <div class="dashboard-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['username']); ?></strong><br>
                                        <small><?php echo $order['email']; ?></small>
                                    </td>
                                    <td><?php echo $order['item_count']; ?> items</td>
                                    <td><strong>Rs <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="view-order.php?id=<?php echo $order['id']; ?>" class="action-btn btn-edit">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Reports Section -->
                <div id="reports-section" class="admin-section" style="display: none;">
                    <div class="section-title">
                        <h2>Sales Reports</h2>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                        <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: var(--shadow);">
                            <h3 style="margin-bottom: 1rem;">Sales by Category</h3>
                            <?php
                            $categorySales = $pdo->query("
                                SELECT p.category, COUNT(*) as sales_count, SUM(oi.price * oi.quantity) as total
                                FROM order_items oi
                                JOIN products p ON oi.product_id = p.id
                                JOIN orders o ON oi.order_id = o.id
                                WHERE o.status = 'completed'
                                GROUP BY p.category
                                ORDER BY total DESC
                            ")->fetchAll();
                            ?>
                            
                            <?php foreach($categorySales as $cat): ?>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem; padding: 0.5rem 0; border-bottom: 1px solid #ecf0f1;">
                                <span><?php echo $cat['category']; ?></span>
                                <span><strong>Rs <?php echo number_format($cat['total'], 2); ?></strong> (<?php echo $cat['sales_count']; ?> items)</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div style="background: white; padding: 1.5rem; border-radius: 12px; box-shadow: var(--shadow);">
                            <h3 style="margin-bottom: 1rem;">Top Sellers</h3>
                            <?php
                            $topSellers = $pdo->query("
                                SELECT u.username, COUNT(p.id) as products_sold
                                FROM users u
                                JOIN products p ON u.id = p.seller_id
                                WHERE p.status = 'sold'
                                GROUP BY u.id
                                ORDER BY products_sold DESC
                                LIMIT 5
                            ")->fetchAll();
                            ?>
                            
                            <?php foreach($topSellers as $seller): ?>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.8rem; padding: 0.5rem 0; border-bottom: 1px solid #ecf0f1;">
                                <span><?php echo htmlspecialchars($seller['username']); ?></span>
                                <span><strong><?php echo $seller['products_sold']; ?></strong> items sold</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div id="settings-section" class="admin-section" style="display: none;">
                    <div class="section-title">
                        <h2>System Settings</h2>
                    </div>
                    
                    <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: var(--shadow);">
                        <form method="POST" action="update-settings.php">
                            <div class="form-group">
                                <label>Site Name</label>
                                <input type="text" value="Thrift Hub" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Contact Email</label>
                                <input type="email" value="admin@thrifthub.com" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Currency</label>
                                <input type="text" value="Rs (Rupees)" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Shipping Rate</label>
                                <input type="text" value="Rs 5.99" readonly>
                            </div>
                            
                            <p style="color: var(--gray); text-align: center;">Settings can be configured in the database</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New User</h3>
                <button class="modal-close" onclick="closeUserModal()">&times;</button>
            </div>
            
            <form method="POST" action="add-user.php">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label>User Type</label>
                    <select name="user_type" required>
                        <option value="buyer">Buyer</option>
                        <option value="seller">Seller</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <button type="submit" class="submit-btn">Create User</button>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub. All rights reserved.</p>
            <p>Buy and sell pre-loved clothing sustainably 🌱</p>
        </div>
    </footer>

    <script>
        function showSection(section) {
            // Hide all sections
            document.querySelectorAll('.admin-section').forEach(el => {
                el.style.display = 'none';
            });
            
            // Show selected section
            document.getElementById(section + '-section').style.display = 'block';
            
            // Update active menu
            document.querySelectorAll('.admin-menu a').forEach(el => {
                el.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        function openUserModal() {
            document.getElementById('userModal').classList.add('active');
        }
        
        function closeUserModal() {
            document.getElementById('userModal').classList.remove('active');
        }
        
        function editUser(userId) {
            // Implement edit user functionality
            alert('Edit user ' + userId);
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target == modal) {
                modal.classList.remove('active');
            }
        }
        
        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.success-message, .error-message').forEach(el => {
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>