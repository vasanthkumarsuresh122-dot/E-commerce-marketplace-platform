<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$searchQuery = $_GET['q'] ?? '';
$user = null;

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
}

// Search products
$searchResults = [];
if (!empty($searchQuery)) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as seller_name, c.name as category_name, c.color as category_color
        FROM products p 
        JOIN users u ON p.seller_id = u.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active' 
        AND (p.title LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
        ORDER BY p.created_at DESC
    ");
    $searchTerm = "%$searchQuery%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $searchResults = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - ApexGP</title>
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
            
            <!-- Search Bar -->
            <div class="flex-grow-1 mx-4">
                <form class="d-flex" method="GET" action="search.php">
                    <div class="input-group">
                        <input class="form-control form-control-gradient" type="search" name="q" 
                               placeholder="Search for products, brands and more..." 
                               value="<?php echo htmlspecialchars($searchQuery); ?>" aria-label="Search">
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

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="dashboard-container">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-search text-primary me-2"></i>Search Results
                    </h1>

                    <?php if (empty($searchQuery)): ?>
                        <div class="text-center text-white py-5">
                            <i class="fas fa-search text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3">Enter a search term</h4>
                            <p>Search for products, brands, and more!</p>
                        </div>
                    <?php else: ?>
                        <div class="mb-4">
                            <h3 class="text-white">
                                Results for "<span class="text-warning"><?php echo htmlspecialchars($searchQuery); ?></span>"
                                <span class="badge bg-primary ms-2"><?php echo count($searchResults); ?> found</span>
                            </h3>
                        </div>

                        <?php if (empty($searchResults)): ?>
                            <div class="text-center text-white py-5">
                                <i class="fas fa-search text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3">No results found</h4>
                                <p>Try different keywords or browse our categories</p>
                                <a href="index.php" class="btn btn-primary-gradient">
                                    <i class="fas fa-home me-2"></i>Back to Home
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach ($searchResults as $product): ?>
                                    <div class="col-lg-3 col-md-4 col-sm-6">
                                        <div class="product-card-flipkart <?php echo $product['quality_verified'] ? 'verified' : 'pending'; ?>">
                                            <div class="product-image-flipkart">
                                                <i class="fas fa-image"></i>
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
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
