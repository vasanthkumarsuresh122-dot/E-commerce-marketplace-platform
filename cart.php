<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

    switch ($action) {
        case 'update_quantity':
            $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
            if ($quantity < 1) {
                $quantity = 1;
            }
            if (updateCartQuantity($userId, $productId, $quantity)) {
                $successMessage = 'Cart updated successfully.';
            } else {
                $errorMessage = 'Unable to update cart item.';
            }
            break;

        case 'remove_item':
            if (removeFromCart($userId, $productId)) {
                $successMessage = 'Item removed from your cart.';
            } else {
                $errorMessage = 'Unable to remove item from cart.';
            }
            break;

        case 'clear_cart':
            if (clearCart($userId)) {
                $successMessage = 'Cart cleared successfully.';
            } else {
                $errorMessage = 'Unable to clear cart.';
            }
            break;
    }

    redirect('cart.php');
}

$cartItems = getCartItems($userId);
$cartTotal = getCartTotal($userId);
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
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="products.php">Products</a>
                <a class="nav-link active" href="cart.php">
                    <i class="fas fa-shopping-cart"></i> Cart (<?php echo count($cartItems); ?>)
                </a>
                <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-white">
                    <i class="fas fa-shopping-cart text-warning me-2"></i>Shopping Cart
                </h2>
            </div>
        </div>

        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($errorMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($successMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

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
                                        <img src="assets/images/placeholder.jpg" class="img-fluid rounded" alt="Product image">
                                    </div>
                                    <div class="col-md-5">
                                        <h5><?php echo htmlspecialchars($item['title']); ?></h5>
                                        <p class="text-muted mb-1">Seller: <?php echo htmlspecialchars($item['seller_name']); ?></p>
                                        <p class="text-muted">Stock: <?php echo (int)$item['stock_quantity']; ?> available</p>
                                    </div>
                                    <div class="col-md-2">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_quantity">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <input type="number"
                                                   name="quantity"
                                                   value="<?php echo (int)$item['quantity']; ?>"
                                                   min="1"
                                                   max="<?php echo max(1, (int)$item['stock_quantity']); ?>"
                                                   class="form-control form-control-sm"
                                                   onchange="this.form.submit()">
                                        </form>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <h6 class="text-warning mb-0">₹<?php echo number_format($item['price'], 2); ?></h6>
                                        <small class="text-muted">each</small>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Remove item">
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
                            <h5 class="mb-0">Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal</span>
                                <span>₹<?php echo number_format($cartTotal, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping</span>
                                <span>₹0.00</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>Total</strong>
                                <strong class="text-warning">₹<?php echo number_format($cartTotal, 2); ?></strong>
                            </div>
                            <a href="checkout.php" class="btn btn-warning w-100 mb-2">
                                Proceed to Checkout
                            </a>
                            <form method="POST" onsubmit="return confirm('Clear all items from your cart?');">
                                <input type="hidden" name="action" value="clear_cart">
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    Clear Cart
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

