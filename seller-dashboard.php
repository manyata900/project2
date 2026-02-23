<?php
require_once 'config.php';

// Check if user is seller
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'seller') {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle product addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category = $_POST['category'];
    
    // Handle image upload
    $image_url = '';
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $target_dir = "uploads/products/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Get file extension
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $image_name;
        
        // Check if image is actual image
        $check = getimagesize($_FILES['product_image']['tmp_name']);
        if($check !== false) {
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
                $image_url = $target_file;
            } else {
                $error = "Failed to upload image";
            }
        } else {
            $error = "File is not an image";
        }
    }
    
    if (empty($title) || empty($price) || empty($category)) {
        $error = "Please fill in all required fields";
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (title, description, price, category, seller_id, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $price, $category, $seller_id, $image_url])) {
            $message = "Product added successfully!";
            // Clear POST data
            $_POST = array();
        } else {
            $error = "Failed to add product";
        }
    }
}

// Handle product update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $product_id = (int)$_POST['product_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category = $_POST['category'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE products SET title = ?, description = ?, price = ?, category = ?, status = ? WHERE id = ? AND seller_id = ?");
    if ($stmt->execute([$title, $description, $price, $category, $status, $product_id, $seller_id])) {
        $message = "Product updated successfully!";
    } else {
        $error = "Failed to update product";
    }
}

// Handle product deletion
if (isset($_GET['delete_product'])) {
    $product_id = (int)$_GET['delete_product'];
    
    // First check if product belongs to this seller
    $check = $pdo->prepare("SELECT id, image_url FROM products WHERE id = ? AND seller_id = ?");
    $check->execute([$product_id, $seller_id]);
    $product = $check->fetch();
    
    if ($product) {
        // Delete image file if exists
        if (!empty($product['image_url']) && file_exists($product['image_url'])) {
            unlink($product['image_url']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
        if ($stmt->execute([$product_id, $seller_id])) {
            $message = "Product deleted successfully";
        } else {
            $error = "Failed to delete product";
        }
    } else {
        $error = "Product not found or you don't have permission";
    }
}

// Fetch seller's products
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
$stmt->execute([$seller_id]);
$products = $stmt->fetchAll();

// Fetch seller's orders
$orders = $pdo->prepare("
    SELECT o.*, oi.product_id, oi.quantity, oi.price, p.title 
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE p.seller_id = ?
    ORDER BY o.order_date DESC
");
$orders->execute([$seller_id]);
$seller_orders = $orders->fetchAll();

// Calculate stats
$total_products = count($products);
$available = array_filter($products, function($p) { return $p['status'] == 'available'; });
$sold = array_filter($products, function($p) { return $p['status'] == 'sold'; });

// Calculate earnings
$total_earnings = 0;
foreach ($seller_orders as $order) {
    $total_earnings += $order['price'] * $order['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .seller-tabs {
            display: flex;
            gap: 1rem;
            margin: 2rem 0;
            flex-wrap: wrap;
        }
        
        .seller-tab {
            padding: 1rem 2rem;
            background-color: #f8f9fa;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: var(--primary);
            transition: all 0.3s;
        }
        
        .seller-tab.active {
            background-color: var(--primary);
            color: white;
        }
        
        .seller-tab:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        .earnings-card {
            background: linear-gradient(135deg, var(--success) 0%, var(--primary) 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .earnings-card::before {
            content: '💰';
            font-size: 8rem;
            position: absolute;
            right: 1rem;
            bottom: -1rem;
            opacity: 0.2;
        }
        
        .earnings-label {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }
        
        .earnings-amount {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .earnings-period {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .product-form {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            display: none;
        }
        
        .product-form.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        .image-preview {
            width: 100px;
            height: 100px;
            border: 2px dashed var(--gray);
            border-radius: 8px;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-size: 0.9rem;
            background-size: cover;
            background-position: center;
        }
        
        .product-image-display {
            width: 50px;
            height: 50px;
            border-radius: 4px;
            background-size: cover;
            background-position: center;
            background-color: var(--light);
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .quick-stat {
            background: white;
            padding: 1.2rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        
        .quick-stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--accent);
        }
        
        .quick-stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .edit-link {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
            margin-right: 0.3rem;
        }
        
        .edit-link:hover {
            background-color: var(--primary-dark);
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
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
            <p>Manage your products, track sales, and grow your business</p>
        </div>
    </section>

    <main class="container">
        <?php if($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="earnings-card">
            <div class="earnings-label">Total Earnings</div>
            <div class="earnings-amount">Rs <?php echo number_format($total_earnings, 2); ?></div>
            <div class="earnings-period">Lifetime sales from <?php echo count($seller_orders); ?> orders</div>
        </div>

        <div class="quick-stats">
            <div class="quick-stat">
                <div class="quick-stat-value"><?php echo $total_products; ?></div>
                <div class="quick-stat-label">Total Products</div>
            </div>
            <div class="quick-stat">
                <div class="quick-stat-value"><?php echo count($available); ?></div>
                <div class="quick-stat-label">Available</div>
            </div>
            <div class="quick-stat">
                <div class="quick-stat-value"><?php echo count($sold); ?></div>
                <div class="quick-stat-label">Sold</div>
            </div>
            <div class="quick-stat">
                <div class="quick-stat-value"><?php echo count($seller_orders); ?></div>
                <div class="quick-stat-label">Orders</div>
            </div>
        </div>

        <div class="seller-tabs">
            <button class="seller-tab active" onclick="showSellerTab('products')">📦 My Products</button>
            <button class="seller-tab" onclick="showSellerTab('orders')">🛍️ Orders</button>
            <button class="seller-tab" onclick="showSellerTab('profile')">👤 Profile</button>
        </div>

        <!-- Products Tab -->
        <div id="products-tab" class="seller-tab-content">
            <button class="add-product-btn" onclick="toggleProductForm()">+ Add New Product</button>
            
            <!-- Add Product Form -->
            <div id="product-form" class="product-form">
                <h3 style="margin-bottom: 1.5rem;">Add New Product</h3>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Product Title *</label>
                        <input type="text" id="title" name="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="price">Price (Rs) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" required>
                                <option value="">Select category</option>
                                <option value="Men" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Men') ? 'selected' : ''; ?>>Men</option>
                                <option value="Women" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Women') ? 'selected' : ''; ?>>Women</option>
                                <option value="Kids" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Kids') ? 'selected' : ''; ?>>Kids</option>
                                <option value="Summer" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Summer') ? 'selected' : ''; ?>>Summer</option>
                                <option value="Winter" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Winter') ? 'selected' : ''; ?>>Winter</option>
                                <option value="Accessories" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="product_image">Product Image</label>
                        <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(this)">
                        <div id="image-preview" class="image-preview">
                            <span>📷 Click to preview</span>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" name="add_product" class="submit-btn">Save Product</button>
                        <button type="button" class="submit-btn" style="background-color: var(--gray);" onclick="toggleProductForm()">Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Products List -->
            <?php if(count($products) > 0): ?>
                <div class="dashboard-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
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
                                <td>
                                    <?php if(!empty($product['image_url']) && file_exists($product['image_url'])): ?>
                                        <div class="product-image-display" style="background-image: url('<?php echo $product['image_url']; ?>');"></div>
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, var(--light), var(--gray)); border-radius: 4px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">📷</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['title']); ?></strong><br>
                                    <small><?php echo $product['description'] ? substr(htmlspecialchars($product['description']), 0, 50) . '...' : ''; ?></small>
                                </td>
                                <td><?php echo $product['category']; ?></td>
                                <td><strong style="color: var(--accent);">Rs <?php echo number_format($product['price'], 2); ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                <td>
                                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="edit-link">Edit</a>
                                    <a href="?delete_product=<?php echo $product['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                    <p style="color: var(--gray); margin-bottom: 1rem;">You haven't listed any products yet</p>
                    <button class="add-product-btn" onclick="toggleProductForm()">Add Your First Product</button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Orders Tab -->
        <div id="orders-tab" class="seller-tab-content" style="display: none;">
            <h2 style="margin-bottom: 1.5rem;">Order History</h2>
            
            <?php if(count($seller_orders) > 0): ?>
                <div class="dashboard-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($seller_orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                                <td><?php echo htmlspecialchars($order['title']); ?></td>
                                <td><?php echo $order['quantity']; ?></td>
                                <td>Rs <?php echo number_format($order['price'], 2); ?></td>
                                <td><strong>Rs <?php echo number_format($order['price'] * $order['quantity'], 2); ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                    <p style="color: var(--gray);">No orders yet</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Profile Tab -->
        <div id="profile-tab" class="seller-tab-content" style="display: none;">
            <h2 style="margin-bottom: 1.5rem;">Profile Settings</h2>
            
            <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: var(--shadow); max-width: 500px;">
                <?php
                $sellerInfo = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $sellerInfo->execute([$seller_id]);
                $seller = $sellerInfo->fetch();
                ?>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" value="<?php echo htmlspecialchars($seller['username']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?php echo htmlspecialchars($seller['email']); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" value="<?php echo date('F j, Y', strtotime($seller['created_at'])); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Account Type</label>
                    <input type="text" value="Seller" readonly>
                </div>
                
                <p style="color: var(--gray); text-align: center;">Contact admin to update your profile information</p>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub. All rights reserved.</p>
            <p>Buy and sell pre-loved clothing sustainably 🌱</p>
        </div>
    </footer>

    <script>
        function showSellerTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.seller-tab-content').forEach(el => {
                el.style.display = 'none';
            });
            
            // Show selected tab
            document.getElementById(tab + '-tab').style.display = 'block';
            
            // Update active tab button
            document.querySelectorAll('.seller-tab').forEach(el => {
                el.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        function toggleProductForm() {
            const form = document.getElementById('product-form');
            form.classList.toggle('active');
        }
        
        function previewImage(input) {
            const preview = document.getElementById('image-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.style.backgroundImage = `url('${e.target.result}')`;
                    preview.style.backgroundSize = 'cover';
                    preview.innerHTML = '';
                }
                reader.readAsDataURL(input.files[0]);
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