<?php
require_once 'config.php';

// Get filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 1000;

// Build query
$query = "SELECT p.*, u.username as seller_name FROM products p 
          JOIN users u ON p.seller_id = u.id 
          WHERE p.status = 'available'";

$params = [];

if ($category !== 'all') {
    $query .= " AND p.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($min_price > 0) {
    $query .= " AND p.price >= ?";
    $params[] = $min_price;
}

if ($max_price < 1000) {
    $query .= " AND p.price <= ?";
    $params[] = $max_price;
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY p.created_at ASC";
        break;
    default: // newest
        $query .= " ORDER BY p.created_at DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get unique categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM products WHERE status = 'available' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .browse-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .filters-sidebar {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .filter-group {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .filter-group h3 {
            margin-bottom: 1rem;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        .price-inputs {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .price-inputs input {
            width: calc(50% - 0.25rem);
        }
        
        .apply-filters-btn {
            width: 100%;
            padding: 1rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .apply-filters-btn:hover {
            background-color: var(--primary-dark);
        }
        
        .clear-filters {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: var(--accent);
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .browse-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .results-count {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .sort-select {
            padding: 0.6rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            font-size: 0.95rem;
            cursor: pointer;
        }
        
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .no-results h3 {
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .no-results p {
            color: var(--gray);
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .browse-container {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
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
                    <li><a href="browse.php" class="active">Browse</a></li>
                    <li><a href="cart.php">Cart</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <section class="welcome-section">
        <div class="container">
            <h2>Browse Sustainable Fashion</h2>
            <p>Find unique pre-loved items that match your style</p>
        </div>
    </section>

    <main class="container">
        <div class="browse-container">
            <!-- Filters Sidebar -->
            <aside class="filters-sidebar">
                <form method="GET" action="browse.php">
                    <div class="filter-group">
                        <h3>Category</h3>
                        <select name="category">
                            <option value="all" <?php echo $category == 'all' ? 'selected' : ''; ?>>All Categories</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo $category == $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <h3>Price Range</h3>
                        <div class="price-inputs">
                            <input type="number" name="min_price" placeholder="Min" min="0" value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                            <span>to</span>
                            <input type="number" name="max_price" placeholder="Max" min="0" value="<?php echo $max_price < 1000 ? $max_price : ''; ?>">
                        </div>
                    </div>
                    
                    <input type="hidden" name="sort" value="<?php echo $sort; ?>">
                    
                    <button type="submit" class="apply-filters-btn">Apply Filters</button>
                    
                    <?php if($category != 'all' || !empty($search) || $min_price > 0 || $max_price < 1000): ?>
                        <a href="browse.php" class="clear-filters">Clear all filters</a>
                    <?php endif; ?>
                </form>
            </aside>
            
            <!-- Products Section -->
            <div>
                <div class="browse-header">
                    <span class="results-count"><?php echo count($products); ?> items found</span>
                    
                    <form method="GET" action="browse.php" style="display: inline;">
                        <?php if($category != 'all'): ?>
                            <input type="hidden" name="category" value="<?php echo $category; ?>">
                        <?php endif; ?>
                        <?php if(!empty($search)): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <?php endif; ?>
                        <?php if($min_price > 0): ?>
                            <input type="hidden" name="min_price" value="<?php echo $min_price; ?>">
                        <?php endif; ?>
                        <?php if($max_price < 1000): ?>
                            <input type="hidden" name="max_price" value="<?php echo $max_price; ?>">
                        <?php endif; ?>
                        
                        <select name="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </form>
                </div>
                
                <?php if(count($products) > 0): ?>
                    <div class="products-grid">
                        <?php foreach($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image"></div>
                            <div class="product-info">
                                <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                                <p class="product-seller" style="color: var(--gray); font-size: 0.9rem; margin-bottom: 0.3rem;">
                                    Seller: <?php echo htmlspecialchars($product['seller_name']); ?>
                                </p>
                                <p class="product-price">$<?php echo number_format($product['price'], 2); ?></p>
                                
                                <?php if(isset($_SESSION['user_id'])): ?>
                                    <form method="POST" action="add-to-cart.php">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="add-to-cart">Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="add-to-cart" style="display: block; text-align: center; text-decoration: none;">Login to Buy</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-results">
                        <h3>No items found</h3>
                        <p>Try adjusting your filters or search criteria</p>
                        <a href="browse.php" class="add-product-btn">Clear all filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub. All rights reserved.</p>
            <p>Buy and sell pre-loved clothing sustainably 🌱</p>
        </div>
    </footer>
</body>
</html>