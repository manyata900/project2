<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Fetch order details
$stmt = $pdo->prepare("
    SELECT o.*, u.username 
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: index.php");
    exit();
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.title 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            <h2>🎉 Order Confirmed!</h2>
            <p>Thank you for shopping sustainably</p>
        </div>
    </section>

    <main class="container">
        <div style="max-width: 600px; margin: 3rem auto; text-align: center;">
            <div style="background: white; padding: 3rem; border-radius: 12px; box-shadow: var(--shadow);">
                <div style="font-size: 5rem; margin-bottom: 1rem;">✅</div>
                
                <h2 style="color: var(--success); margin-bottom: 1rem;">Order Placed Successfully!</h2>
                
                <p style="margin-bottom: 0.5rem;">Order #<?php echo $order_id; ?></p>
                <p style="color: var(--gray); margin-bottom: 2rem;">Placed on <?php echo date('F j, Y', strtotime($order['order_date'])); ?></p>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; text-align: left;">
                    <h3 style="margin-bottom: 1rem;">Order Summary</h3>
                    
                    <?php foreach($items as $item): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span><?php echo htmlspecialchars($item['title']); ?> x<?php echo $item['quantity']; ?></span>
                        <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #ddd;">
                        <div style="display: flex; justify-content: space-between; font-weight: 700;">
                            <span>Total</span>
                            <span style="color: var(--accent);">$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <p style="margin-bottom: 2rem;">A confirmation email has been sent to your email address.</p>
                
                <a href="browse.php" class="add-product-btn" style="background-color: var(--accent);">Continue Shopping</a>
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