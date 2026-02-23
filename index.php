<?php
require_once 'config.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = $isLoggedIn ? $_SESSION['username'] : 'Guest';

// Get selected category from URL if any
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : 'all';

// Build query based on category
if ($selectedCategory === 'all') {
    $stmt = $pdo->query("SELECT p.*, u.username as seller_name FROM products p 
                         JOIN users u ON p.seller_id = u.id 
                         WHERE p.status = 'available'
                         ORDER BY p.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.username as seller_name FROM products p 
                          JOIN users u ON p.seller_id = u.id 
                          WHERE p.status = 'available' AND p.category = ?
                          ORDER BY p.created_at DESC");
    $stmt->execute([$selectedCategory]);
}
$products = $stmt->fetchAll();

// Get counts for each category
$categoryCounts = [];
$categories = ['Men', 'Women', 'Kids', 'Summer', 'Winter'];
foreach ($categories as $cat) {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE status = 'available' AND category = ?");
    $countStmt->execute([$cat]);
    $categoryCounts[$cat] = $countStmt->fetchColumn();
}

// Function to check if image exists and return proper path
function getProductImage($image_url) {
    if (!empty($image_url) && file_exists($image_url)) {
        return $image_url;
    }
    return 'images/placeholder.jpg'; // Create a placeholder image
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thrift Hub - Discover Sustainable Fashion</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .product-image {
            width: 100%;
            height: 220px;
            background-color: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-size: 3rem;
            position: relative;
            overflow: hidden;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-image.no-image::before {
            content: '📷';
            font-size: 4rem;
            opacity: 0.5;
        }
        
        .product-category-tag {
            background-color: var(--light);
            color: var(--primary);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .category-btn {
            text-decoration: none;
            display: inline-block;
        }
        
        .category-btn.active {
            background-color: var(--primary);
            color: white;
        }
        
        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            grid-column: 1 / -1;
        }
        
        .results-count {
            text-align: right;
            margin-bottom: 1rem;
            color: var(--gray);
            font-size: 0.95rem;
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
                    <?php if(!$isLoggedIn): ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php else: ?>
                        <li><a href="logout.php">Logout</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="search-bar">
                <form action="browse.php" method="GET" style="display: flex; gap: 0.5rem; width: 100%;">
                    <input type="text" name="search" placeholder="Search for clothes, accessories...">
                    <button type="submit">🔍</button>
                </form>
            </div>
        </div>
    </header>

    <section class="welcome-section">
        <div class="container">
            <h2>Sustainable Fashion for Everyone</h2>
            <p>Discover unique pre-loved items at great prices</p>
        </div>
    </section>

    <main class="container">
        <div class="category-filters">
            <a href="index.php?category=all" class="category-btn <?php echo $selectedCategory === 'all' ? 'active' : ''; ?>">
                All
            </a>
            
            <?php if($categoryCounts['Men'] > 0): ?>
            <a href="index.php?category=Men" class="category-btn <?php echo $selectedCategory === 'Men' ? 'active' : ''; ?>">
                Men
            </a>
            <?php endif; ?>
            
            <?php if($categoryCounts['Women'] > 0): ?>
            <a href="index.php?category=Women" class="category-btn <?php echo $selectedCategory === 'Women' ? 'active' : ''; ?>">
                Women
            </a>
            <?php endif; ?>
            
            <?php if($categoryCounts['Kids'] > 0): ?>
            <a href="index.php?category=Kids" class="category-btn <?php echo $selectedCategory === 'Kids' ? 'active' : ''; ?>">
                Kids
            </a>
            <?php endif; ?>
            
            <?php if($categoryCounts['Summer'] > 0): ?>
            <a href="index.php?category=Summer" class="category-btn <?php echo $selectedCategory === 'Summer' ? 'active' : ''; ?>">
                Summer
            </a>
            <?php endif; ?>
            
            <?php if($categoryCounts['Winter'] > 0): ?>
            <a href="index.php?category=Winter" class="category-btn <?php echo $selectedCategory === 'Winter' ? 'active' : ''; ?>">
                Winter
            </a>
            <?php endif; ?>
        </div>

        <?php if($selectedCategory !== 'all'): ?>
            <div class="results-count">
                Showing <?php echo count($products); ?> item(s) in <strong><?php echo htmlspecialchars($selectedCategory); ?></strong>
                <?php if(count($products) > 0): ?>
                    <a href="index.php" style="color: var(--accent); margin-left: 1rem; text-decoration: none;">Clear filter</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="products-grid">
            <?php if(count($products) > 0): ?>
                <?php foreach($products as $product): ?>
                <div class="product-card" data-category="<?php echo $product['category']; ?>">
                    <div class="product-image">
                        <?php 
                        $imagePath = getProductImage($product['image_url'] ?? '');
                        if ($imagePath !== 'images/placeholder.jpg' && file_exists($product['image_url'])): 
                        ?>
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                        <?php else: ?>
                            <div class="product-image no-image"></div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span class="product-category-tag"><?php echo $product['category']; ?></span>
                        </div>
                        <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                        <p class="product-seller" style="color: var(--gray); font-size: 0.9rem; margin-bottom: 0.3rem;">
                            Seller: <?php echo htmlspecialchars($product['seller_name']); ?>
                        </p>
                        <p class="product-price">Rs <?php echo number_format($product['price'], 2); ?></p>
                        
                        <?php if($isLoggedIn): ?>
                            <form method="POST" action="add-to-cart.php">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="redirect" value="index.php<?php echo $selectedCategory !== 'all' ? '?category='.urlencode($selectedCategory) : ''; ?>">
                                <button type="submit" class="add-to-cart">Add to Cart</button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="add-to-cart" style="display: block; text-align: center; text-decoration: none;">Login to Buy</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-products">
                    <h3>No products found in <?php echo htmlspecialchars($selectedCategory); ?></h3>
                    <p>Try checking other categories or check back later for new items</p>
                    <a href="index.php" class="add-product-btn">View All Products</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub. All rights reserved.</p>
            <p>Buy and sell pre-loved clothing sustainably 🌱</p>
        </div>
    </footer>

    <script>
        // Animation for products
        document.addEventListener('DOMContentLoaded', function() {
            const products = document.querySelectorAll('.product-card');
            products.forEach((product, index) => {
                product.style.animation = `fadeInUp 0.5s ease ${index * 0.1}s both`;
            });
        });
        
        // Show message when item added to cart
        const urlParams = new URLSearchParams(window.location.search);
        const msg = urlParams.get('msg');
        if(msg === 'cart_added') {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'success-message';
            messageDiv.textContent = '✅ Item added to cart!';
            document.querySelector('main').insertBefore(messageDiv, document.querySelector('.category-filters').nextSibling);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 3000);
        }
    </script>
</body>
</html>