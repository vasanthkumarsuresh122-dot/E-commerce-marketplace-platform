<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);
$categories = getCategories();
$selectedCategory = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Get products with filters
global $pdo;
$whereClause = "WHERE p.status = 'active'";
$params = [];

if ($selectedCategory) {
    $whereClause .= " AND p.category_id = ?";
    $params[] = $selectedCategory;
}

if ($search) {
    $whereClause .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT p.*, u.username as seller_name, c.name as category_name, c.color as category_color, c.icon as category_icon
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    $whereClause
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products - ApexGP</title>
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
                </span>
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home me-1"></i>Dashboard
                </a>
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
                        <i class="fas fa-box text-primary me-2"></i>Browse Products
                    </h5>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php" class="active">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a></li>
                        <li><a href="my_products.php">
                            <i class="fas fa-store me-2"></i>My Products
                        </a></li>
                        <li><a href="add_product.php">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                    </ul>

                    <!-- Categories Filter -->
                    <div class="mt-4">
                        <h6 class="text-muted mb-3">Categories</h6>
                        <div class="list-group">
                            <a href="products.php" class="list-group-item list-group-item-action <?php echo !$selectedCategory ? 'active' : ''; ?>">
                                All Categories
                            </a>
                            <?php foreach ($categories as $category): ?>
                                <a href="products.php?category=<?php echo $category['id']; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $selectedCategory == $category['id'] ? 'active' : ''; ?>">
                                    <i class="<?php echo $category['icon']; ?> me-2" style="color: <?php echo $category['color']; ?>;"></i>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-box text-primary me-2"></i>Browse Products
                    </h1>

                    <!-- Search and Filters -->
                    <div class="card card-gradient mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-8">
                                    <div class="input-group">
                                        <span class="input-group-text bg-transparent border-0">
                                            <i class="fas fa-search text-primary"></i>
                                        </span>
                                        <input type="text" class="form-control form-control-gradient" name="search" 
                                               placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-primary-gradient w-100">
                                        <i class="fas fa-search me-2"></i>Search
                                    </button>
                                </div>
                                <?php if ($selectedCategory): ?>
                                    <input type="hidden" name="category" value="<?php echo $selectedCategory; ?>">
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <?php if (empty($products)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-box-open text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No products found</h4>
                                <p class="text-muted">Try adjusting your search criteria or browse all categories.</p>
                                <a href="products.php" class="btn btn-primary-gradient">
                                    <i class="fas fa-refresh me-2"></i>View All Products
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($products as $product): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="product-card <?php echo $product['quality_verified'] ? 'verified' : 'pending'; ?>">
                                        <div class="product-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                        <div class="product-info">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($product['title']); ?></h6>
                                                <span class="badge <?php echo $product['quality_verified'] ? 'bg-success' : 'bg-warning'; ?>">
                                                    <?php echo $product['quality_verified'] ? 'Verified' : 'Pending'; ?>
                                                </span>
                                            </div>
                                            <p class="text-muted small mb-2">by <?php echo htmlspecialchars($product['seller_name']); ?></p>
                                            <p class="text-muted small mb-2">
                                                <i class="<?php echo $product['category_icon'] ?? 'fas fa-tag'; ?> me-1" style="color: <?php echo $product['category_color'] ?? '#007bff'; ?>;"></i>
                                                <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                            </p>
                                            <p class="text-muted small mb-3">
                                                <?php echo substr(htmlspecialchars($product['description']), 0, 100); ?>...
                                            </p>
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($product['product_type']); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <a href="../product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary-gradient btn-sm flex-grow-1">
                                                    <i class="fas fa-eye me-1"></i>View Details
                                                </a>
                                                <a href="messages.php?to=<?php echo $product['seller_id']; ?>&product=<?php echo $product['id']; ?>" class="btn btn-success-gradient btn-sm">
                                                    <i class="fas fa-envelope"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Pagination would go here -->
                        <div class="text-center mt-4">
                            <p class="text-muted">Showing <?php echo count($products); ?> products</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
