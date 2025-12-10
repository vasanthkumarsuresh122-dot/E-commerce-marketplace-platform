<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    redirect('products.php');
}

$product = getProductById($productId);

if (!$product) {
    redirect('products.php');
}

trackProductView($productId, $_SESSION['user_id'] ?? null);

$user = null;
$successMessage = '';
$errorMessage = '';
$isFavorited = false;
$isWatching = false;

if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
    $isFavorited = isProductFavorited($_SESSION['user_id'], $productId);
    $isWatching = isWatchingProduct($_SESSION['user_id'], $productId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }

    switch ($action) {
        case 'add_to_cart':
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            if ($product['stock_quantity'] !== null && $quantity > $product['stock_quantity']) {
                $errorMessage = 'Requested quantity exceeds available stock.';
            } else {
                if (addToCart($_SESSION['user_id'], $productId, $quantity)) {
                    $successMessage = 'Product added to your cart.';
                } else {
                    $errorMessage = 'Unable to add product to cart. Please try again.';
                }
            }
            break;

        case 'toggle_favorite':
            if ($isFavorited) {
                if (removeFromFavorites($_SESSION['user_id'], $productId)) {
                    $isFavorited = false;
                    $successMessage = 'Product removed from favorites.';
                } else {
                    $errorMessage = 'Could not remove product from favorites. Please try again.';
                }
            } else {
                if (addToFavorites($_SESSION['user_id'], $productId)) {
                    $isFavorited = true;
                    $successMessage = 'Product added to favorites.';
                } else {
                    $errorMessage = 'Could not add product to favorites. Please try again.';
                }
            }
            break;
        case 'toggle_watch':
            if ($isWatching) {
                if (unwatchProduct($_SESSION['user_id'], $productId)) {
                    $isWatching = false;
                    $successMessage = 'Stopped watching this product.';
                } else {
                    $errorMessage = 'Could not update watch status. Please try again.';
                }
            } else {
                if (watchProduct($_SESSION['user_id'], $productId)) {
                    $isWatching = true;
                    $successMessage = 'You will be notified on significant price drops.';
                } else {
                    $errorMessage = 'Could not update watch status. Please try again.';
                }
            }
            break;
    }

    $product = getProductById($productId);
}

$averageRating = getProductAverageRating($productId);
$reviews = getProductReviews($productId);
$relatedProducts = searchProducts($product['title'], $product['category_id'], null, null, 4, 0);
$availableCoupons = getAvailableCouponsForAmount($product['price'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - ApexGP</title>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="index.php">Home</a>
                    <a class="nav-link" href="products.php">Products</a>
                    <?php if ($user): ?>
                        <a class="nav-link" href="cart.php">Cart</a>
                        <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                        <a class="nav-link" href="logout.php">Logout</a>
                    <?php else: ?>
                        <a class="nav-link" href="login.php">Login</a>
                        <a class="nav-link" href="register.php">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($successMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($errorMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <?php
                            $imageUrl = 'assets/images/placeholder.jpg';
                            if (!empty($product['images'])) {
                                $decoded = json_decode($product['images'], true);
                                if (is_array($decoded) && !empty($decoded[0])) {
                                    $imageUrl = htmlspecialchars($decoded[0]);
                                }
                            }
                        ?>
                        <img src="<?php echo $imageUrl; ?>" class="img-fluid rounded" alt="Product image">
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h1 class="h3"><?php echo htmlspecialchars($product['title']); ?></h1>
                        <p class="text-muted mb-2">Category: <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></p>
                        <p class="text-muted mb-2">Seller: <?php echo htmlspecialchars($product['seller_name']); ?> (<?php echo htmlspecialchars($product['seller_email']); ?>)</p>
                        <div class="d-flex align-items-center mb-3">
                            <span class="badge bg-<?php echo $product['quality_verified'] ? 'success' : 'warning'; ?> me-2">
                                <i class="fas fa-<?php echo $product['quality_verified'] ? 'check' : 'clock'; ?> me-1"></i>
                                <?php echo $product['quality_verified'] ? 'Quality Verified' : 'Pending Verification'; ?>
                            </span>
                            <span class="badge bg-secondary"><?php echo ucfirst($product['product_type']); ?></span>
                        </div>
                        <h2 class="text-warning mb-3">₹<?php echo number_format($product['price'], 2); ?></h2>

                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

                        <?php if (!empty($product['shipping_info'])): ?>
                            <div class="mb-3">
                                <h6>Shipping Information</h6>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($product['shipping_info'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($product['return_policy'])): ?>
                            <div class="mb-3">
                                <h6>Return Policy</h6>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($product['return_policy'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (($product['seller_id'] ?? null) !== ($_SESSION['user_id'] ?? null)): ?>
                            <div class="mt-4">
                                <form method="POST" class="row g-2 align-items-center">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <div class="col-4 col-sm-3">
                                        <input type="number" name="quantity" value="1" min="1" max="<?php echo max(1, $product['stock_quantity'] ?? 99); ?>" class="form-control">
                                    </div>
                                    <div class="col-8 col-sm-5">
                                        <button type="submit" class="btn btn-warning w-100">
                                            <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                        </button>
                                    </div>
                                </form>

                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_favorite">
                                    <button type="submit" class="btn btn-outline-danger mt-2">
                                        <i class="fas fa-heart<?php echo $isFavorited ? '' : '-o'; ?> me-2"></i>
                                        <?php echo $isFavorited ? 'Remove from Favorites' : 'Add to Favorites'; ?>
                                    </button>
                                </form>

                                <form method="POST" class="d-inline ms-2">
                                    <input type="hidden" name="action" value="toggle_watch">
                                    <button type="submit" class="btn btn-outline-info mt-2">
                                        <i class="fas fa-bell<?php echo $isWatching ? '' : '-slash'; ?> me-2"></i>
                                        <?php echo $isWatching ? 'Watching Price' : 'Watch Price'; ?>
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mt-4" role="alert">
                                <i class="fas fa-info-circle me-2"></i>You are the seller of this product.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-4">
            <div class="col-lg-8">
                <?php $pred = getPriceDropPrediction($productId); ?>
                <div class="alert <?php echo $pred['likely'] ? 'alert-warning' : 'alert-secondary'; ?>">
                    <i class="fas fa-chart-line me-2"></i>
                    <strong>Price Trend:</strong> <?php echo htmlspecialchars($pred['message']); ?>
                    <span class="ms-2">(Confidence: <?php echo (int)$pred['confidence']; ?>%)</span>
                </div>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Product Description</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        <ul class="list-unstyled mt-3">
                            <?php if (!empty($product['brand'])): ?>
                                <li><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand']); ?></li>
                            <?php endif; ?>
                            <?php if (!empty($product['model'])): ?>
                                <li><strong>Model:</strong> <?php echo htmlspecialchars($product['model']); ?></li>
                            <?php endif; ?>
                            <?php if (!empty($product['sku'])): ?>
                                <li><strong>SKU:</strong> <?php echo htmlspecialchars($product['sku']); ?></li>
                            <?php endif; ?>
                            <?php if (!empty($product['weight'])): ?>
                                <li><strong>Weight:</strong> <?php echo htmlspecialchars($product['weight']); ?> kg</li>
                            <?php endif; ?>
                            <?php if (!empty($product['dimensions'])): ?>
                                <li><strong>Dimensions:</strong> <?php echo htmlspecialchars($product['dimensions']); ?></li>
                            <?php endif; ?>
                            <li><strong>Stock:</strong> <?php echo htmlspecialchars($product['stock_quantity'] ?? 0); ?> available</li>
                            <li><strong>Condition:</strong> <?php echo htmlspecialchars(ucfirst($product['product_type'])); ?> (Rating: <?php echo (int)$product['condition_rating']; ?>/5)</li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Customer Reviews</h5>
                        <span class="badge bg-primary"><?php echo (int)($averageRating['review_count'] ?? 0); ?> reviews</span>
                    </div>
                    <div class="card-body">
                        <?php if ($averageRating && $averageRating['review_count'] > 0): ?>
                            <div class="d-flex align-items-center mb-4">
                                <div class="display-4 text-warning me-3"><?php echo number_format($averageRating['average_rating'], 1); ?></div>
                                <div>
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= round($averageRating['average_rating']) ? '' : '-o'; ?> text-warning"></i>
                                    <?php endfor; ?>
                                    <div class="text-muted"><?php echo (int)$averageRating['review_count']; ?> verified ratings</div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($reviews)): ?>
                            <p class="text-muted mb-0">No reviews yet. Be the first to review this product.</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($review['username']); ?></h6>
                                            <div class="text-warning">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o'; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></small>
                                    </div>
                                    <?php if (!empty($review['title'])): ?>
                                        <h6 class="mt-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                                    <?php endif; ?>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <?php if (!empty($availableCoupons)): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Available Offers</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($availableCoupons as $coupon): ?>
                                <div class="mb-3 p-2 border rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-success"><?php echo htmlspecialchars($coupon['code']); ?></span>
                                        <small class="text-muted"><?php echo htmlspecialchars($coupon['name']); ?></small>
                                    </div>
                                    <p class="mb-1 small"><?php echo htmlspecialchars($coupon['description'] ?? 'Special offer on this product'); ?></p>
                                    <p class="mb-1 small text-muted">
                                        Min order: ₹<?php echo number_format($coupon['min_order_amount'], 2); ?>
                                    </p>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            onclick="navigator.clipboard.writeText('<?php echo htmlspecialchars($coupon['code']); ?>'); alert('Coupon code copied. Use it at checkout.');">
                                        Apply at Checkout
                                    </button>
                                </div>
                            <?php endforeach; ?>
                            <small class="text-muted d-block">Enter the coupon code on the payment page to get the discount.</small>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Seller Information</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="mb-1"><?php echo htmlspecialchars($product['seller_name']); ?></h6>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($product['seller_email']); ?></p>
                        <p class="mb-1">
                            <strong>Seller Points:</strong>
                            <?php echo (int)($product['seller_points'] ?? 0); ?>
                        </p>
                        <p class="mb-0">
                            <strong>Seller Level:</strong>
                            <?php echo (int)($product['seller_level'] ?? 0); ?>
                        </p>
                    </div>
                </div>

                <?php if (!empty($product['tags'])): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Tags</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach (json_decode($product['tags'], true) ?? [] as $tag): ?>
                                <span class="badge bg-secondary me-1 mb-1"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($relatedProducts)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Related Products</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($relatedProducts as $related): ?>
                                <?php if ($related['id'] === $productId) { continue; } ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3" style="width: 60px;">
                                        <img src="assets/images/placeholder.jpg" class="img-fluid rounded" alt="Related product">
                                    </div>
                                    <div>
                                        <h6 class="mb-1">
                                            <a href="product_detail.php?id=<?php echo $related['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($related['title']); ?>
                                            </a>
                                        </h6>
                                        <div class="text-warning fw-semibold">₹<?php echo number_format($related['price'], 2); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

