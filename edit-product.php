<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch product details
if ($user_type == 'admin') {
    // Admin can edit any product
    $stmt = $pdo->prepare("SELECT p.*, u.username as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
} else {
    // Sellers can only edit their own products
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$product_id, $user_id]);
}

$product = $stmt->fetch();

if (!$product) {
    header("Location: " . ($user_type == 'admin' ? 'admin-dashboard.php' : 'seller-dashboard.php'));
    exit();
}

$message = '';
$error = '';

// Handle product update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category = $_POST['category'];
    $status = $_POST['status'];
    
    if (empty($title) || empty($price) || empty($category)) {
        $error = "Please fill in all required fields";
    } else {
        if ($user_type == 'admin') {
            $stmt = $pdo->prepare("UPDATE products SET title = ?, description = ?, price = ?, category = ?, status = ? WHERE id = ?");
            $success = $stmt->execute([$title, $description, $price, $category, $status, $product_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET title = ?, description = ?, price = ?, category = ?, status = ? WHERE id = ? AND seller_id = ?");
            $success = $stmt->execute([$title, $description, $price, $category, $status, $product_id, $user_id]);
        }
        
        if ($success) {
            $message = "Product updated successfully!";
            // Refresh product data
            if ($user_type == 'admin') {
                $stmt = $pdo->prepare("SELECT p.*, u.username as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
                $stmt->execute([$product_id]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
                $stmt->execute([$product_id, $user_id]);
            }
            $product = $stmt->fetch();
        } else {
            $error = "Failed to update product";
        }
    }
}

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_image'])) {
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
            // Delete old image if exists
            if (!empty($product['image_url']) && file_exists($product['image_url'])) {
                unlink($product['image_url']);
            }
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
                // Update database with new image path
                $stmt = $pdo->prepare("UPDATE products SET image_url = ? WHERE id = ?");
                if ($stmt->execute([$target_file, $product_id])) {
                    $message = "Image uploaded successfully!";
                    // Refresh product data
                    if ($user_type == 'admin') {
                        $stmt = $pdo->prepare("SELECT p.*, u.username as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
                        $stmt->execute([$product_id]);
                    } else {
                        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
                        $stmt->execute([$product_id, $user_id]);
                    }
                    $product = $stmt->fetch();
                } else {
                    $error = "Failed to update database";
                }
            } else {
                $error = "Failed to upload image";
            }
        } else {
            $error = "File is not an image";
        }
    } else {
        $error = "Please select an image";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Thrift Hub</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .current-image {
            width: 200px;
            height: 200px;
            border-radius: 8px;
            background-size: cover;
            background-position: center;
            margin-bottom: 1rem;
            border: 2px solid var(--light);
        }
        
        .image-upload-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }
        
        .image-preview {
            width: 150px;
            height: 150px;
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
            <h2>Edit Product</h2>
            <p>Update your product information</p>
        </div>
    </section>

    <main class="container">
        <div style="max-width: 600px; margin: 2rem auto;">
            <?php if($message): ?>
                <div class="success-message"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: var(--shadow);">
                <!-- Current Image Display -->
                <?php if(!empty($product['image_url']) && file_exists($product['image_url'])): ?>
                    <div style="text-align: center; margin-bottom: 2rem;">
                        <h4>Current Image</h4>
                        <div class="current-image" style="background-image: url('<?php echo $product['image_url']; ?>'); margin: 1rem auto;"></div>
                    </div>
                <?php endif; ?>
                
                <!-- Image Upload Form -->
                <div class="image-upload-section">
                    <h4 style="margin-bottom: 1rem;">Update Product Image</h4>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="product_image">Choose New Image</label>
                            <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(this)">
                            <div id="image-preview" class="image-preview">
                                <span>📷 New image preview</span>
                            </div>
                        </div>
                        <button type="submit" name="upload_image" class="submit-btn" style="background-color: var(--primary);">Upload Image</button>
                    </form>
                </div>
                
                <!-- Product Edit Form -->
                <form method="POST" action="">
                    <h4 style="margin: 2rem 0 1rem;">Product Details</h4>
                    
                    <div class="form-group">
                        <label for="title">Product Title *</label>
                        <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="price">Price (Rs) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" required>
                                <option value="Men" <?php echo $product['category'] == 'Men' ? 'selected' : ''; ?>>Men</option>
                                <option value="Women" <?php echo $product['category'] == 'Women' ? 'selected' : ''; ?>>Women</option>
                                <option value="Kids" <?php echo $product['category'] == 'Kids' ? 'selected' : ''; ?>>Kids</option>
                                <option value="Summer" <?php echo $product['category'] == 'Summer' ? 'selected' : ''; ?>>Summer</option>
                                <option value="Winter" <?php echo $product['category'] == 'Winter' ? 'selected' : ''; ?>>Winter</option>
                                <option value="Accessories" <?php echo $product['category'] == 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="available" <?php echo $product['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="sold" <?php echo $product['status'] == 'sold' ? 'selected' : ''; ?>>Sold</option>
                        </select>
                    </div>
                    
                    <?php if($user_type == 'admin'): ?>
                        <div class="form-group">
                            <label>Seller</label>
                            <input type="text" value="<?php echo htmlspecialchars($product['seller_name']); ?>" readonly>
                        </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" name="update_product" class="submit-btn">Update Product</button>
                        <a href="<?php echo $user_type == 'admin' ? 'admin-dashboard.php' : 'seller-dashboard.php'; ?>" class="submit-btn" style="background-color: var(--gray); text-align: center; text-decoration: none;">Cancel</a>
                    </div>
                </form>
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