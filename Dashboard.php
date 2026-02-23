<?php
require_once 'config.php';

// Check if user is seller (simplified for demo)
$seller_id = 2; // Jane Smith's ID from sample data

// Fetch seller's products
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
$stmt->execute([$seller_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get seller info
$stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$seller_id]);
$seller = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thrift Hub - Seller Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .seller-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .number {
            font-size: 2rem;
            color: #e74c3c;
            font-weight: bold;
        }
        
        .add-product-btn {
            background-color: #27ae60;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            margin-bottom: 2rem;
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
            <div class="search-bar">
                <input type="text" placeholder="Search products...">
                <button>🔍</button>
            </div>
        </div>
    </header>

    <section class="welcome-section">
        <div class="container">
            <h2>Welcome, <?php echo $seller['username']; ?></h2>
            <p>Manage your products and track sales</p>
        </div>
    </section>

    <main class="container">
        <div class="seller-stats">
            <div class="stat-card">
                <h3>Total Products</h3>
                <div class="number"><?php echo count($products); ?></div>
            </div>
            <div class="stat-card">
                <h3>Available</h3>
                <div class="number">
                    <?php 
                    $available = array_filter($products, function($p) { return $p['status'] == 'available'; });
                    echo count($available);
                    ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Sold</h3>
                <div class="number">
                    <?php 
                    $sold = array_filter($products, function($p) { return $p['status'] == 'sold'; });
                    echo count($sold);
                    ?>
                </div>
            </div>
        </div>

        <button class="add-product-btn" onclick="window.location.href='add-product.php'">+ Add New Product</button>

        <h2>Your Products</h2>
        <div class="dashboard-table">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $product): ?>
                    <tr>
                        <td><?php echo $product['title']; ?></td>
                        <td><?php echo $product['category']; ?></td>
                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $product['status']; ?>">
                                <?php echo ucfirst($product['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="edit-product.php?id=<?php echo $product['id']; ?>" style="margin-right: 10px;">Edit</a>
                            <a href="delete-product.php?id=<?php echo $product['id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub</p>
            <p>Buy and sell pre-loved clothing sustainably</p>
        </div>
    </footer>
</body>
</html>