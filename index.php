<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Get featured products and categories
$featuredProducts = getProducts(12, 0);
$categories = getCategories();
$user = null;

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SwapNShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-rocket text-warning me-2"></i>SwapNShop
            </a>
            
            <!-- Search Bar -->
            <div class="flex-grow-1 mx-4">
                <form class="d-flex" method="GET" action="search.php">
                    <div class="input-group">
                        <input class="form-control form-control-gradient" type="search" name="q" placeholder="Search for products, brands and more..." aria-label="Search">
                        <button class="btn btn-warning" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>

            <div class="navbar-nav ms-auto">
                <?php if ($user): ?>
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($user['first_name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <?php if ($user['role'] === 'admin'): ?>
                                <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="user/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>My Dashboard</a></li>
                                <li><a class="dropdown-item" href="user/my_products.php"><i class="fas fa-store me-2"></i>My Products</a></li>
                                <li><a class="dropdown-item" href="user/messages.php"><i class="fas fa-envelope me-2"></i>Messages</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-sign-in-alt me-1"></i>Login
                    </a>
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus me-1"></i>Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="container-fluid py-5">
        <div class="row">
            <div class="col-12">
                <div class="hero-banner text-center text-white py-5">
                    <h1 class="display-4 fw-bold mb-4">
                        Welcome to <span class="text-warning">S N S-Kart</span>
                    </h1>
                    <p class="lead mb-4">
                        The Future of Hybrid E-commerce: Where B2C Innovation Meets C2C Trust
                    </p>
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="feature-highlight">
                                        <i class="fas fa-shield-alt text-primary mb-2"></i>
                                        <h6>Quality Verified</h6>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="feature-highlight">
                                        <i class="fas fa-gamepad text-success mb-2"></i>
                                        <h6>Earn Rewards</h6>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="feature-highlight">
                                        <i class="fas fa-users text-info mb-2"></i>
                                        <h6>Trusted Community</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Categories Section -->
    <div class="container py-5">
        <h2 class="text-center text-white mb-5">
            <i class="fas fa-th-large me-2"></i>Shop by Category
        </h2>
        <div class="row g-4">
            <?php foreach ($categories as $category): ?>
                <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                    <a href="products.php?category=<?php echo $category['id']; ?>" class="text-decoration-none">
                        <div class="category-card">
                            <div class="category-icon" style="background: <?php echo $category['color']; ?>;">
                                <i class="<?php echo $category['icon']; ?>"></i>
                            </div>
                            <h6 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h6>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Featured Products Section -->
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-white mb-0">
                <i class="fas fa-star me-2"></i>Featured Products
            </h2>
            <a href="products.php" class="btn btn-outline-light">
                View All <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        
        <?php if (empty($featuredProducts)): ?>
            <div class="text-center text-white py-5">
                <i class="fas fa-box-open" style="font-size: 4rem;"></i>
                <h4 class="mt-3">No products available yet</h4>
                <p>Be the first to add a product to our marketplace!</p>
                <?php if ($user && $user['role'] !== 'admin'): ?>
                    <a href="user/add_product.php" class="btn btn-warning btn-lg">
                        <i class="fas fa-plus me-2"></i>Add Your First Product
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <?php
                            $imagePath = 'assets/images/placeholder.jpg';
                            if (!empty($product['images'])) {
                                $decodedImages = json_decode($product['images'], true);
                                if (is_array($decodedImages) && !empty($decodedImages[0])) {
                                    $imagePath = htmlspecialchars($decodedImages[0]);
                                }
                            }
                        ?>
                        <div class="product-card-flipkart <?php echo $product['quality_verified'] ? 'verified' : 'pending'; ?>">
                            <div class="product-image-flipkart">
                                <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" class="img-fluid">
                                <?php if ($product['quality_verified']): ?>
                                    <div class="verified-badge">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info-flipkart">
                                <h6 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h6>
                                <p class="product-seller">by <?php echo htmlspecialchars($product['seller_name']); ?></p>
                                <div class="product-rating">
                                    <div class="stars">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $product['condition_rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="rating-text">(<?php echo $product['condition_rating']; ?>/5)</span>
                                </div>
                                <div class="product-price-section">
                                    <span class="product-price">₹<?php echo number_format($product['price'], 2); ?></span>
                                    <span class="product-type"><?php echo ucfirst($product['product_type']); ?></span>
                                </div>
                                <div class="product-actions">
                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm w-100">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Call to Action Section -->
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <div class="cta-section">
                    <h2 class="text-white mb-4">Ready to Start Selling?</h2>
                    <p class="text-white mb-4">
                        Join thousands of sellers on SwapNShop and start your journey in the hybrid e-commerce marketplace.
                    </p>
                    <?php if (!$user): ?>
                        <a href="register.php" class="btn btn-warning btn-lg me-3">
                            <i class="fas fa-user-plus me-2"></i>Get Started Free
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                    <?php elseif ($user['role'] !== 'admin'): ?>
                        <a href="user/add_product.php" class="btn btn-warning btn-lg">
                            <i class="fas fa-plus me-2"></i>Add Your Product
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-rocket text-warning me-2"></i>SwapNShop</h5>
                    <p>The future of hybrid e-commerce marketplace.</p>
                </div>
                <div class="col-md-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="products.php" class="text-white-50">Browse Products</a></li>
                        <li><a href="categories.php" class="text-white-50">Categories</a></li>
                        <li><a href="about.php" class="text-white-50">About Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Features</h6>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-shield-alt text-success me-2"></i>Quality Verification</li>
                        <li><i class="fas fa-gamepad text-warning me-2"></i>Gamification</li>
                        <li><i class="fas fa-users text-info me-2"></i>Trusted Community</li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
