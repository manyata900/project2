<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?msg=login_required");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $redirect = isset($_POST['redirect']) ? $_POST['redirect'] : 'index.php';
    
    // Check if product exists and is available
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'available'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        // Check if item already in cart
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $cart_item = $stmt->fetch();
        
        if ($cart_item) {
            // Update quantity
            $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
            $stmt->execute([$cart_item['id']]);
            $message = "updated";
        } else {
            // Add new item
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
            $stmt->execute([$user_id, $product_id]);
            $message = "added";
        }
        
        // Redirect back with success message
        $redirect_url = $redirect;
        if (strpos($redirect_url, '?') !== false) {
            $redirect_url .= "&msg=cart_$message";
        } else {
            $redirect_url .= "?msg=cart_$message";
        }
        
        header("Location: " . $redirect_url);
    } else {
        header("Location: index.php?error=product_not_available");
    }
} else {
    header("Location: index.php");
}
exit();
?>