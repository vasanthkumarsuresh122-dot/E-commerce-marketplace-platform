<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);
$stats = getDashboardStats($_SESSION['user_id'], 'user');
$recentProducts = getProducts(8, 0);
$userBadges = getUserBadges($_SESSION['user_id']);
$categories = getCategories();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>
                    <span class="badge-points ms-2"><?php echo $user['points']; ?> pts</span>
                </span>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="sidebar">
                    <h5 class="mb-4">
                        <i class="fas fa-user-circle text-primary me-2"></i>My Account
                    </h5>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php" class="active">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a></li>
                        <li><a href="my_products.php">
                            <i class="fas fa-store me-2"></i>My Products
                        </a></li>
                        <li><a href="offline_checks.php">
                            <i class="fas fa-clipboard-check me-2"></i>Offline Checks
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                        <li><a href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                        <li><a href="achievements.php">
                            <i class="fas fa-trophy me-2"></i>Achievements
                        </a></li>
                    </ul>

                    <!-- User Stats -->
                    <div class="mt-4">
                        <h6 class="text-muted mb-3">Your Stats</h6>
                        <div class="stats-card primary mb-2">
                            <div class="d-flex justify-content-between">
                                <span>Level</span>
                                <span class="fw-bold"><?php echo $stats['level']; ?></span>
                            </div>
                        </div>
                        <div class="stats-card success mb-2">
                            <div class="d-flex justify-content-between">
                                <span>Points</span>
                                <span class="fw-bold"><?php echo $stats['points']; ?></span>
                            </div>
                        </div>
                        <div class="stats-card warning mb-2">
                            <div class="d-flex justify-content-between">
                                <span>Products</span>
                                <span class="fw-bold"><?php echo $stats['my_products']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-home text-primary me-2"></i>Welcome Back, <?php echo htmlspecialchars($user['first_name']); ?>!
                    </h1>

                    <!-- User Level Progress -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card card-gradient">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-trophy me-2"></i>Level Progress
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span>Level <?php echo $stats['level']; ?></span>
                                        <span><?php echo $stats['points']; ?> / <?php echo ($stats['level'] * 1000); ?> points</span>
                                    </div>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo min(100, ($stats['points'] / ($stats['level'] * 1000)) * 100); ?>%; background: var(--rainbow-gradient);"></div>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo ($stats['level'] * 1000) - $stats['points']; ?> points to next level
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Badges -->
                    <?php if (!empty($userBadges)): ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card card-gradient">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-medal me-2"></i>Recent Badges
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach (array_slice($userBadges, 0, 6) as $badge): ?>
                                        <div class="col-md-2 col-sm-4 col-6 mb-3">
                                            <div class="text-center">
                                                <i class="<?php echo $badge['badge_icon']; ?> text-warning" style="font-size: 2rem;"></i>
                                                <p class="small mt-1 mb-0"><?php echo htmlspecialchars($badge['badge_name']); ?></p>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Categories -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card card-gradient">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-th-large me-2"></i>Browse Categories
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($categories as $category): ?>
                                        <div class="col-md-2 col-sm-4 col-6 mb-3">
                                            <a href="products.php?category=<?php echo $category['id']; ?>" class="text-decoration-none">
                                                <div class="feature-card text-center">
                                                    <i class="<?php echo $category['icon']; ?>" style="color: <?php echo $category['color']; ?>; font-size: 2rem;"></i>
                                                    <h6 class="mt-2 mb-0"><?php echo htmlspecialchars($category['name']); ?></h6>
                                                </div>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Featured Products -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card card-gradient">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-star me-2"></i>Featured Products
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recentProducts)): ?>
                                        <div class="text-center text-muted py-4">
                                            <i class="fas fa-box-open text-muted" style="font-size: 3rem;"></i>
                                            <p class="mt-2">No products available yet</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="row">
                                            <?php foreach (array_slice($recentProducts, 0, 4) as $product): ?>
                                            <div class="col-md-3 col-sm-6 mb-3">
                                                <div class="product-card <?php echo $product['quality_verified'] ? 'verified' : 'pending'; ?>">
                                                    <div class="product-image">
                                                        <i class="fas fa-image"></i>
                                                    </div>
                                                    <div class="product-info">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($product['title']); ?></h6>
                                                        <p class="text-muted small mb-1">by <?php echo htmlspecialchars($product['seller_name']); ?></p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                                                            <span class="badge <?php echo $product['quality_verified'] ? 'bg-success' : 'bg-warning'; ?>">
                                                                <?php echo $product['quality_verified'] ? 'Verified' : 'Pending'; ?>
                                                            </span>
                                                        </div>
                                                        <div class="mt-2">
                                                            <a href="../product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary-gradient btn-sm w-100">
                                                                <i class="fas fa-eye me-1"></i>View Details
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="text-center mt-3">
                                            <a href="products.php" class="btn btn-primary-gradient">
                                                <i class="fas fa-eye me-2"></i>View All Products
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card card-gradient">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-bolt me-2"></i>Quick Actions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <a href="add_product.php" class="btn btn-success-gradient w-100">
                                                <i class="fas fa-plus me-2"></i>Sell Product
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="messages.php" class="btn btn-info-gradient w-100">
                                                <i class="fas fa-envelope me-2"></i>Send Message
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="my_products.php" class="btn btn-warning-gradient w-100">
                                                <i class="fas fa-store me-2"></i>My Products
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="achievements.php" class="btn btn-danger-gradient w-100">
                                                <i class="fas fa-trophy me-2"></i>Achievements
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
