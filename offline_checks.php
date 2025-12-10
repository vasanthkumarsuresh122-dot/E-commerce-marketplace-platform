<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = sanitize($_POST['product_id'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    if (empty($productId)) {
        $error = 'Invalid product selected.';
    } else {
        if (markProductOfflineChecked($productId, $_SESSION['user_id'], $notes)) {
            $success = 'Offline check marked as completed.';
        } else {
            $error = 'Failed to update offline check status. Make sure this product is assigned to you.';
        }
    }
}

$assignedProducts = getOfflineCheckAssignments($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline Checks - ApexGP</title>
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
                        <li><a href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a></li>
                        <li><a href="my_products.php">
                            <i class="fas fa-store me-2"></i>My Products
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                        <li><a href="offline_checks.php" class="active">
                            <i class="fas fa-clipboard-check me-2"></i>Offline Checks
                        </a></li>
                        <li><a href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                        <li><a href="achievements.php">
                            <i class="fas fa-trophy me-2"></i>Achievements
                        </a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-clipboard-check text-primary me-2"></i>Offline Product Checks
                    </h1>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($assignedProducts)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No products assigned for offline check</h4>
                                <p class="text-muted">When an admin assigns you as an offline checker, products will appear here.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card card-gradient">
                            <div class="card-header card-header-gradient">
                                <h5 class="mb-0">
                                    <i class="fas fa-box me-2"></i>Assigned Products
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($assignedProducts as $product): ?>
                                    <div class="card mb-4">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="product-image">
                                                        <i class="fas fa-image"></i>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <h5><?php echo htmlspecialchars($product['title']); ?></h5>
                                                    <p class="text-muted mb-2">
                                                        <strong>Seller:</strong> <?php echo htmlspecialchars($product['seller_name']); ?>
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Category:</strong> <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Type:</strong> <?php echo ucfirst($product['product_type']); ?>
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Condition:</strong> <?php echo (int)$product['condition_rating']; ?>/5
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Price:</strong> ₹<?php echo number_format($product['price'], 2); ?>
                                                    </p>
                                                    <p class="mb-0">
                                                        <strong>Description:</strong><br>
                                                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                                                    </p>
                                                </div>
                                                <div class="col-md-3">
                                                    <form method="POST">
                                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                        <div class="mb-2">
                                                            <label class="form-label">Offline Check Notes</label>
                                                            <textarea class="form-control form-control-gradient" name="notes" rows="3" placeholder="Enter your offline observations..."></textarea>
                                                        </div>
                                                        <div class="d-grid gap-2 mt-2">
                                                            <button type="submit" class="btn btn-success-gradient w-100">
                                                                <i class="fas fa-check me-2"></i>Mark as Checked
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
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


