<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);

// Get user's products
global $pdo;
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.color as category_color
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.seller_id = ? 
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$userProducts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - ApexGP</title>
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
                        <i class="fas fa-store text-primary me-2"></i>My Store
                    </h5>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a></li>
                        <li><a href="my_products.php" class="active">
                            <i class="fas fa-store me-2"></i>My Products
                        </a></li>
                        <li><a href="add_product.php">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-store text-primary me-2"></i>My Products
                        </h1>
                        <a href="add_product.php" class="btn btn-primary-gradient">
                            <i class="fas fa-plus me-2"></i>Add New Product
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stats-card primary">
                                <div class="stats-number text-primary"><?php echo count($userProducts); ?></div>
                                <div class="stats-label">Total Products</div>
                                <i class="fas fa-box text-primary mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card success">
                                <div class="stats-number text-success"><?php echo count(array_filter($userProducts, function($p) { return $p['status'] === 'active'; })); ?></div>
                                <div class="stats-label">Active</div>
                                <i class="fas fa-check text-success mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card warning">
                                <div class="stats-number text-warning"><?php echo count(array_filter($userProducts, function($p) { return $p['status'] === 'pending_verification'; })); ?></div>
                                <div class="stats-label">Pending</div>
                                <i class="fas fa-clock text-warning mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card info">
                                <div class="stats-number text-info"><?php echo count(array_filter($userProducts, function($p) { return $p['quality_verified']; })); ?></div>
                                <div class="stats-label">Verified</div>
                                <i class="fas fa-shield-alt text-info mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Products List -->
                    <?php if (empty($userProducts)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-store text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No products yet</h4>
                                <p class="text-muted">Start selling by adding your first product!</p>
                                <a href="add_product.php" class="btn btn-primary-gradient">
                                    <i class="fas fa-plus me-2"></i>Add Your First Product
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card card-gradient">
                            <div class="card-header card-header-gradient">
                                <h5 class="mb-0">
                                    <i class="fas fa-list me-2"></i>Your Products
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-gradient">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Category</th>
                                                <th>Price</th>
                                                <th>Status</th>
                                                <th>Verification</th>
                                                <th>Date Added</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($userProducts as $product): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="product-image me-3" style="width: 50px; height: 50px;">
                                                                <i class="fas fa-image"></i>
                                                            </div>
                                                            <div>
                                                                <h6 class="mb-0"><?php echo htmlspecialchars($product['title']); ?></h6>
                                                                <small class="text-muted"><?php echo ucfirst($product['product_type']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge" style="background-color: <?php echo $product['category_color'] ?? '#007bff'; ?>;">
                                                            <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                                        </span>
                                                    </td>
                                                    <td class="fw-bold">$<?php echo number_format($product['price'], 2); ?></td>
                                                    <td>
                                                        <?php
                                                        $statusClass = '';
                                                        switch($product['status']) {
                                                            case 'active': $statusClass = 'bg-success'; break;
                                                            case 'pending_verification': $statusClass = 'bg-warning'; break;
                                                            case 'inactive': $statusClass = 'bg-secondary'; break;
                                                            case 'sold': $statusClass = 'bg-info'; break;
                                                            default: $statusClass = 'bg-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $product['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($product['quality_verified']): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check me-1"></i>Verified
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">
                                                                <i class="fas fa-clock me-1"></i>Pending
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="../product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-info btn-sm">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-warning btn-sm">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
