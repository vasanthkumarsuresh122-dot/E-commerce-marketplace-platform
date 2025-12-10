<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);
$stats = getEnhancedDashboardStats(null, 'admin');

$totalRevenueStmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total
    FROM orders
    WHERE status IN ('confirmed', 'shipped', 'delivered')
");
$totalRevenue = $totalRevenueStmt->fetch()['total'] ?? 0;

$monthlyRevenueStmt = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total_amount) AS total
    FROM orders
    WHERE status IN ('confirmed', 'shipped', 'delivered')
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$monthlyRevenue = array_reverse($monthlyRevenueStmt->fetchAll());

$topCategoriesStmt = $pdo->query("
    SELECT c.name, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY product_count DESC
    LIMIT 6
");
$topCategories = $topCategoriesStmt->fetchAll();

$topProductsStmt = $pdo->query("
    SELECT p.title, u.username AS seller_name, SUM(o.quantity) AS total_sold, SUM(o.total_amount) AS total_revenue
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN users u ON p.seller_id = u.id
    WHERE o.status IN ('confirmed', 'shipped', 'delivered')
    GROUP BY p.id, p.title, u.username
    ORDER BY total_revenue DESC
    LIMIT 5
");
$topProducts = $topProductsStmt->fetchAll();

$recentUsersStmt = $pdo->query("
    SELECT username, email, created_at, points
    FROM users
    WHERE role = 'user'
    ORDER BY created_at DESC
    LIMIT 5
");
$recentUsers = $recentUsersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP Admin
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>
                </span>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-lg-3">
                <div class="sidebar">
                    <h5 class="mb-4">
                        <i class="fas fa-tachometer-alt text-primary me-2"></i>Admin Panel
                    </h5>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php">
                            <i class="fas fa-box me-2"></i>Products
                        </a></li>
                        <li><a href="users.php">
                            <i class="fas fa-users me-2"></i>Users
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                        <li><a href="verification.php">
                            <i class="fas fa-shield-alt me-2"></i>Quality Verification
                        </a></li>
                        <li><a href="analytics.php" class="active">
                            <i class="fas fa-chart-bar me-2"></i>Analytics
                        </a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-chart-bar text-info me-2"></i>Analytics
                        </h1>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stats-card primary">
                                <div class="stats-number text-primary"><?php echo number_format($stats['total_products']); ?></div>
                                <div class="stats-label">Products</div>
                                <i class="fas fa-box text-primary mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card success">
                                <div class="stats-number text-success"><?php echo number_format($stats['total_users']); ?></div>
                                <div class="stats-label">Users</div>
                                <i class="fas fa-users text-success mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card warning">
                                <div class="stats-number text-warning">₹<?php echo number_format($totalRevenue, 2); ?></div>
                                <div class="stats-label">Total Revenue</div>
                                <i class="fas fa-coins text-warning mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card info">
                                <div class="stats-number text-info"><?php echo number_format($stats['pending_orders'] ?? 0); ?></div>
                                <div class="stats-label">Pending Orders</div>
                                <i class="fas fa-box-open text-info mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card card-gradient h-100">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-chart-line me-2"></i>Revenue (Last 6 Months)
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($monthlyRevenue)): ?>
                                        <p class="text-muted text-center">Not enough data yet.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($monthlyRevenue as $month): ?>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><?php echo htmlspecialchars($month['month']); ?></span>
                                                    <span class="fw-semibold text-warning">₹<?php echo number_format($month['total'], 2); ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <div class="card card-gradient h-100">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-layer-group me-2"></i>Top Categories
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($topCategories)): ?>
                                        <p class="text-muted text-center">No categories found.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($topCategories as $category): ?>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span><?php echo htmlspecialchars($category['name']); ?></span>
                                                    <span class="badge bg-primary"><?php echo $category['product_count']; ?> products</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card card-gradient h-100">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-fire me-2"></i>Top Performing Products
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($topProducts)): ?>
                                        <p class="text-muted text-center">No order data yet.</p>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php foreach ($topProducts as $product): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex justify-content-between">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($product['title']); ?></h6>
                                                        <span class="badge bg-success">₹<?php echo number_format($product['total_revenue'], 2); ?></span>
                                                    </div>
                                                    <small class="text-muted">
                                                        Seller: <?php echo htmlspecialchars($product['seller_name']); ?> |
                                                        Units sold: <?php echo (int)$product['total_sold']; ?>
                                                    </small>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <div class="card card-gradient h-100">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0">
                                        <i class="fas fa-user-plus me-2"></i>New Users
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recentUsers)): ?>
                                        <p class="text-muted text-center">No users yet.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($recentUsers as $recentUser): ?>
                                                <li class="list-group-item">
                                                    <div class="d-flex justify-content-between">
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($recentUser['username']); ?></h6>
                                                            <small class="text-muted"><?php echo htmlspecialchars($recentUser['email']); ?></small>
                                                        </div>
                                                        <span class="badge bg-info text-dark">Points: <?php echo (int)$recentUser['points']; ?></span>
                                                    </div>
                                                    <small class="text-muted">
                                                        Joined: <?php echo date('M j, Y', strtotime($recentUser['created_at'])); ?>
                                                    </small>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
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

