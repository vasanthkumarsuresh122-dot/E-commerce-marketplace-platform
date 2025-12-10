# ApexGP - New Features Setup Guide

This guide will help you set up the new features that were missing from your ApexGP marketplace:

## 🛒 New Features Added

### 1. **Shopping Cart System**
- Add products to cart
- Update quantities
- Remove items
- View cart total
- Clear entire cart

### 2. **Payment & Transaction System**
- Multiple payment methods
- Transaction tracking
- Payment status management
- Order processing

### 3. **Product Management Enhancements**
- Product views tracking
- Favorites/Wishlist
- Stock management
- Enhanced product details
- Product reviews and ratings

### 4. **Order Management**
- Complete order lifecycle
- Order status tracking
- Shipping information
- Order history

### 5. **User Experience Features**
- Notifications system
- Address management
- Coupon system
- Enhanced search

## 📋 Setup Instructions

### Step 1: Database Setup

1. **Import the new database features:**
   ```sql
   -- Run this in phpMyAdmin or MySQL command line
   SOURCE database/missing_features.sql;
   ```

2. **Verify the new tables were created:**
   ```sql
   SHOW TABLES;
   ```
   
   You should see these new tables:
   - `cart`
   - `payment_methods`
   - `transactions`
   - `product_views`
   - `product_favorites`
   - `product_reviews`
   - `review_helpfulness`
   - `notifications`
   - `coupons`
   - `user_coupon_usage`
   - `user_addresses`

### Step 2: Update Existing Files

The following files have been updated with new functions:
- `includes/functions.php` - Added 50+ new functions for all features

### Step 3: Create New PHP Files

You'll need to create these new files for the frontend functionality:

#### 3.1 Cart Management
Create `cart.php`:
```php
<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getUserById($_SESSION['user_id']);
$cartItems = getCartItems($_SESSION['user_id']);
$cartTotal = getCartTotal($_SESSION['user_id']);

// Handle cart actions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    $productId = $_POST['product_id'] ?? 0;
    
    switch ($action) {
        case 'update_quantity':
            $quantity = $_POST['quantity'] ?? 1;
            updateCartQuantity($_SESSION['user_id'], $productId, $quantity);
            break;
        case 'remove_item':
            removeFromCart($_SESSION['user_id'], $productId);
            break;
        case 'clear_cart':
            clearCart($_SESSION['user_id']);
            break;
    }
    
    redirect('cart.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="products.php">Products</a>
                <a class="nav-link active" href="cart.php">
                    <i class="fas fa-shopping-cart"></i> Cart (<?= count($cartItems) ?>)
                </a>
                <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <h2 class="text-white mb-4">
                    <i class="fas fa-shopping-cart text-warning me-2"></i>Shopping Cart
                </h2>
                
                <?php if (empty($cartItems)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                            <h4>Your cart is empty</h4>
                            <p class="text-muted">Add some products to get started!</p>
                            <a href="products.php" class="btn btn-warning">Browse Products</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-lg-8">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-3">
                                                <img src="assets/images/placeholder.jpg" class="img-fluid rounded" alt="Product">
                                            </div>
                                            <div class="col-md-5">
                                                <h5><?= htmlspecialchars($item['title']) ?></h5>
                                                <p class="text-muted mb-1">Seller: <?= htmlspecialchars($item['seller_name']) ?></p>
                                                <p class="text-muted">Stock: <?= $item['stock_quantity'] ?> available</p>
                                            </div>
                                            <div class="col-md-2">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="update_quantity">
                                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>" 
                                                           min="1" max="<?= $item['stock_quantity'] ?>" 
                                                           class="form-control form-control-sm" 
                                                           onchange="this.form.submit()">
                                                </form>
                                            </div>
                                            <div class="col-md-2">
                                                <h6 class="text-warning">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></h6>
                                            </div>
                                            <div class="col-md-1">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="remove_item">
                                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Order Summary</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span>₹<?= number_format($cartTotal, 2) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Shipping:</span>
                                        <span>₹0.00</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Total:</strong>
                                        <strong class="text-warning">₹<?= number_format($cartTotal, 2) ?></strong>
                                    </div>
                                    <a href="checkout.php" class="btn btn-warning w-100 mb-2">Proceed to Checkout</a>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="clear_cart">
                                        <button type="submit" class="btn btn-outline-danger w-100" 
                                                onclick="return confirm('Are you sure you want to clear your cart?')">
                                            Clear Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
```

#### 3.2 Product View Page
Create `product.php`:
```php
<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$productId = $_GET['id'] ?? 0;
$product = getProductById($productId);

if (!$product) {
    redirect('products.php');
}

// Track product view
trackProductView($productId, $_SESSION['user_id'] ?? null);

$reviews = getProductReviews($productId);
$averageRating = getProductAverageRating($productId);
$isFavorited = false;

if (isset($_SESSION['user_id'])) {
    $isFavorited = isProductFavorited($_SESSION['user_id'], $productId);
}

// Handle actions
if ($_POST && isset($_SESSION['user_id'])) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_to_cart':
            $quantity = $_POST['quantity'] ?? 1;
            if (addToCart($_SESSION['user_id'], $productId, $quantity)) {
                $success = 'Product added to cart successfully!';
            } else {
                $error = 'Failed to add product to cart.';
            }
            break;
        case 'toggle_favorite':
            if ($isFavorited) {
                removeFromFavorites($_SESSION['user_id'], $productId);
            } else {
                addToFavorites($_SESSION['user_id'], $productId);
            }
            redirect("product.php?id=$productId");
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['title']) ?> - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="products.php">Products</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Login</a>
                    <a class="nav-link" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <img src="assets/images/placeholder.jpg" class="img-fluid rounded" alt="Product Image">
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h1 class="h3"><?= htmlspecialchars($product['title']) ?></h1>
                        <p class="text-muted">by <?= htmlspecialchars($product['seller_name']) ?></p>
                        
                        <?php if ($averageRating['average_rating']): ?>
                            <div class="mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="text-warning me-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?= $i <= $averageRating['average_rating'] ? '' : '-o' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="text-muted">(<?= $averageRating['review_count'] ?> reviews)</span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <h2 class="text-warning mb-3">₹<?= number_format($product['price'], 2) ?></h2>
                        
                        <div class="mb-3">
                            <strong>Condition:</strong> <?= ucfirst($product['product_type']) ?>
                            <span class="badge bg-<?= $product['condition_rating'] >= 4 ? 'success' : ($product['condition_rating'] >= 3 ? 'warning' : 'danger') ?> ms-2">
                                <?= $product['condition_rating'] ?>/5
                            </span>
                        </div>
                        
                        <div class="mb-3">
                            <strong>Stock:</strong> <?= $product['stock_quantity'] ?> available
                        </div>
                        
                        <?php if ($product['quality_verified']): ?>
                            <div class="mb-3">
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>Quality Verified
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="POST" class="mb-3">
                                <input type="hidden" name="action" value="add_to_cart">
                                <div class="row">
                                    <div class="col-4">
                                        <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" class="form-control">
                                    </div>
                                    <div class="col-8">
                                        <button type="submit" class="btn btn-warning w-100">
                                            <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </form>
                            
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="toggle_favorite">
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="fas fa-heart<?= $isFavorited ? '' : '-o' ?> me-2"></i>
                                    <?= $isFavorited ? 'Remove from Favorites' : 'Add to Favorites' ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-warning">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Purchase
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Product Description</h5>
                    </div>
                    <div class="card-body">
                        <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (!empty($reviews)): ?>
            <div class="row mt-5">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Customer Reviews</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($reviews as $review): ?>
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6><?= htmlspecialchars($review['username']) ?></h6>
                                            <div class="text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star<?= $i <= $review['rating'] ? '' : '-o' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <small class="text-muted"><?= date('M j, Y', strtotime($review['created_at'])) ?></small>
                                    </div>
                                    <?php if ($review['title']): ?>
                                        <h6 class="mt-2"><?= htmlspecialchars($review['title']) ?></h6>
                                    <?php endif; ?>
                                    <p class="mt-2"><?= nl2br(htmlspecialchars($review['review_text'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
```

#### 3.3 Checkout & Payment Page
The `checkout.php` file (already included in the project root) handles:
- Selecting or adding shipping addresses
- Adding and selecting payment methods
- Applying coupons and calculating totals
- Creating orders, recording transactions, and clearing the cart
- Redirecting to `checkout_success.php` after a successful payment

Ensure the `cart.php` page links to `checkout.php` so users can complete their purchase.

#### 3.4 Payment Success Page
Create `checkout_success.php` (already included) to show a confirmation once the payment is processed.  
It reads the latest checkout session details and displays the order IDs, totals, and quick links to view orders or continue shopping.

#### 3.5 Enhanced User Dashboard
Update `user/dashboard.php` to include the new features:

```php
// Add these sections to your existing dashboard

// My Products section with edit/active options
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-box text-primary me-2"></i>My Products</h5>
        </div>
        <div class="card-body">
            <?php 
            $myProducts = getUserProducts($_SESSION['user_id']);
            $activeProducts = getUserProducts($_SESSION['user_id'], 'active');
            ?>
            <div class="row text-center">
                <div class="col-6">
                    <h3 class="text-primary"><?= count($myProducts) ?></h3>
                    <p class="text-muted">Total Products</p>
                </div>
                <div class="col-6">
                    <h3 class="text-success"><?= count($activeProducts) ?></h3>
                    <p class="text-muted">Active Products</p>
                </div>
            </div>
            <div class="mt-3">
                <a href="my_products.php" class="btn btn-primary btn-sm me-2">View All</a>
                <a href="add_product.php" class="btn btn-success btn-sm">Add New</a>
            </div>
        </div>
    </div>
</div>

// Cart section
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-shopping-cart text-warning me-2"></i>Shopping Cart</h5>
        </div>
        <div class="card-body">
            <?php 
            $cartItems = getCartItems($_SESSION['user_id']);
            $cartTotal = getCartTotal($_SESSION['user_id']);
            ?>
            <div class="row text-center">
                <div class="col-6">
                    <h3 class="text-warning"><?= count($cartItems) ?></h3>
                    <p class="text-muted">Items in Cart</p>
                </div>
                <div class="col-6">
                    <h3 class="text-success">₹<?= number_format($cartTotal, 2) ?></h3>
                    <p class="text-muted">Cart Total</p>
                </div>
            </div>
            <div class="mt-3">
                <a href="../cart.php" class="btn btn-warning btn-sm">View Cart</a>
            </div>
        </div>
    </div>
</div>

// Favorites section
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-heart text-danger me-2"></i>Favorites</h5>
        </div>
        <div class="card-body">
            <?php $favorites = getUserFavorites($_SESSION['user_id']); ?>
            <div class="text-center">
                <h3 class="text-danger"><?= count($favorites) ?></h3>
                <p class="text-muted">Favorite Products</p>
            </div>
            <div class="mt-3">
                <a href="favorites.php" class="btn btn-danger btn-sm">View Favorites</a>
            </div>
        </div>
    </div>
</div>

// Orders section
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-shopping-bag text-info me-2"></i>My Orders</h5>
        </div>
        <div class="card-body">
            <?php 
            $orders = getOrders($_SESSION['user_id']);
            $completedOrders = array_filter($orders, function($order) { return $order['status'] === 'delivered'; });
            ?>
            <div class="row text-center">
                <div class="col-6">
                    <h3 class="text-info"><?= count($orders) ?></h3>
                    <p class="text-muted">Total Orders</p>
                </div>
                <div class="col-6">
                    <h3 class="text-success"><?= count($completedOrders) ?></h3>
                    <p class="text-muted">Completed</p>
                </div>
            </div>
            <div class="mt-3">
                <a href="orders.php" class="btn btn-info btn-sm">View Orders</a>
            </div>
        </div>
    </div>
</div>
```

### Step 4: Update Product Links

Update your existing product listing pages to link to the new product view page:

```php
// In products.php, index.php, and search.php, change product links from:
<a href="product.php?id=<?= $product['id'] ?>">

// And add "Add to Cart" buttons:
<?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" action="product.php?id=<?= $product['id'] ?>" class="d-inline">
        <input type="hidden" name="action" value="add_to_cart">
        <input type="hidden" name="quantity" value="1">
        <button type="submit" class="btn btn-warning btn-sm">
            <i class="fas fa-shopping-cart"></i> Add to Cart
        </button>
    </form>
<?php endif; ?>
```

### Step 5: Test the Features

1. **Test Cart Functionality:**
   - Add products to cart
   - Update quantities
   - Remove items
   - View cart total

2. **Test Product Views:**
   - Click on products to view details
   - Check if views are being tracked

3. **Test Favorites:**
   - Add/remove products from favorites
   - View favorites list

4. **Test User Dashboard:**
   - Check if new stats are showing
   - Verify "My Products" section

## 🎯 Features Now Available

✅ **Shopping Cart System** - Complete cart functionality  
✅ **Product View Tracking** - Track product page views  
✅ **Favorites/Wishlist** - Save favorite products  
✅ **Enhanced Product Management** - Edit and manage products  
✅ **Order System** - Complete order lifecycle  
✅ **Payment Integration** - Ready for payment gateway integration  
✅ **Reviews & Ratings** - Product review system  
✅ **Notifications** - User notification system  
✅ **Address Management** - User address storage  
✅ **Coupon System** - Discount coupon functionality  
✅ **Enhanced Search** - Advanced product search  

## 🔧 Next Steps

1. **Payment Gateway Integration:**
   - Integrate with Razorpay, Stripe, or PayPal
   - Update the checkout process

2. **Email Notifications:**
   - Set up email notifications for orders
   - Send order confirmations

3. **File Upload:**
   - Implement product image upload
   - Add user avatar upload

4. **Admin Features:**
   - Create admin interface for managing orders
   - Add product approval workflow

## 📞 Support

If you encounter any issues during setup, check:
1. Database connection in `config/database.php`
2. All new tables were created successfully
3. PHP functions are working correctly
4. File permissions are set properly

The system is now ready with all the missing features you requested!
