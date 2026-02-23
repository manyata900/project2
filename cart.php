<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?msg=login_required");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle quantity updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_quantity'])) {
        $cart_id = $_POST['cart_id'];
        $quantity = max(1, (int)$_POST['quantity']);
        
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$quantity, $cart_id, $user_id]);
        
        header("Location: cart.php?msg=updated");
        exit();
    }
    
    if (isset($_POST['remove_item'])) {
        $cart_id = $_POST['cart_id'];
        
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $user_id]);
        
        header("Location: cart.php?msg=removed");
        exit();
    }
    
    if (isset($_POST['checkout'])) {
        header("Location: checkout.php");
        exit();
    }
}

// Fetch cart items with product images
$stmt = $pdo->prepare("
    SELECT c.*, p.title, p.price, p.seller_id, p.image_url, u.username as seller_name 
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE c.user_id = ?
    ORDER BY c.added_at DESC
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
$shipping = 5.99; // Flat shipping rate
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$total = $subtotal + $shipping;

// Function to check if image exists
function getProductImage($image_url) {
    if (!empty($image_url) && file_exists($image_url)) {
        return $image_url;
    }
    return 'images/placeholder.jpg';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .cart-item-image {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            overflow: hidden;
            background-color: var(--light);
        }
        
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .cart-item-image.no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--gray);
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin: 3rem 0;
        }
        
        .empty-cart h2 {
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .empty-cart p {
            color: var(--gray);
            margin-bottom: 2rem;
        }
        
        .shop-now-btn {
            display: inline-block;
            padding: 1rem 2rem;
            background-color: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        
        .shop-now-btn:hover {
            background-color: var(--accent-hover);
        }
        
        .cart-message {
            background-color: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #155724;
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-price {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--accent);
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid var(--light);
            border-radius: 4px;
            text-align: center;
        }
        
        .update-btn {
            padding: 0.5rem 1rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .remove-btn {
            padding: 0.5rem 1rem;
            background-color: var(--accent);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .cart-item {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .cart-item-image {
                margin: 0 auto;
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
                    <li><a href="cart.php" class="active">Cart</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="welcome-section">
        <div class="container">
            <h2>Your Shopping Cart</h2>
            <p><?php echo count($cart_items); ?> item(s) in your cart</p>
        </div>
    </section>

    <main class="container">
        <?php if(isset($_GET['msg'])): ?>
            <div class="cart-message">
                <?php 
                if($_GET['msg'] == 'added') echo "✅ Item added to cart!";
                if($_GET['msg'] == 'updated') echo "🔄 Cart updated successfully!";
                if($_GET['msg'] == 'removed') echo "🗑️ Item removed from cart!";
                ?>
            </div>
        <?php endif; ?>
        
        <?php if(count($cart_items) > 0): ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <?php 
                            $imagePath = getProductImage($item['image_url'] ?? '');
                            if ($imagePath !== 'images/placeholder.jpg' && file_exists($item['image_url'])): 
                            ?>
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                            <?php else: ?>
                                <div class="cart-item-image no-image">📷</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cart-item-details">
                            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 0.5rem;">
                                Seller: <?php echo htmlspecialchars($item['seller_name']); ?>
                            </p>
                            <p class="cart-item-price">Rs <?php echo number_format($item['price'], 2); ?> each</p>
                        </div>
                        
                        <div class="cart-item-actions">
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                <div class="quantity-control">
                                    <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="10" class="quantity-input">
                                    <button type="submit" name="update_quantity" class="update-btn">Update</button>
                                </div>
                            </form>
                            
                            <form method="POST" action="" style="display: inline; margin-top: 0.5rem;">
                                <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" name="remove_item" class="remove-btn" onclick="return confirm('Remove this item from cart?')">Remove</button>
                            </form>
                            
                            <p style="margin-top: 0.5rem; font-weight: 600;">
                                Total: Rs <?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <h3 style="margin-bottom: 1.5rem;">Order Summary</h3>
                    
                    <div class="summary-item">
                        <span>Subtotal (<?php echo count($cart_items); ?> items)</span>
                        <span>Rs <?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span>Shipping</span>
                        <span>Rs <?php echo number_format($shipping, 2); ?></span>
                    </div>
                    
                    <div class="summary-total">
                        <span>Total</span>
                        <span>Rs <?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <form method="POST" action="">
                        <button type="submit" name="checkout" class="checkout-btn">Proceed to Checkout</button>
                    </form>
                    
                    <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: var(--gray);">
                        Secure checkout powered by Thrift Hub
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet</p>
                <a href="browse.php" class="shop-now-btn">Start Shopping</a>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">
            <p>© 2026 Thrift Hub. All rights reserved.</p>
            <p>Buy and sell pre-loved clothing sustainably 🌱</p>
        </div>
    </footer>

    <script>
        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.cart-message').forEach(el => {
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>