<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$buyerOrders = getOrders($userId, 'buyer');
$sellerOrders = getOrders($userId, 'seller');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - ApexGP</title>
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
                <a class="nav-link active" href="orders.php">
                    <i class="fas fa-receipt me-1"></i>My Orders
                </a>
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
                        <li><a href="orders.php" class="active">
                            <i class="fas fa-receipt me-2"></i>My Orders
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-receipt text-info me-2"></i>My Orders
                        </h1>
                        <a href="../products.php" class="btn btn-primary-gradient">
                            <i class="fas fa-shopping-bag me-2"></i>Shop More
                        </a>
                    </div>

                    <ul class="nav nav-pills mb-3" id="ordersTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="buyer-tab" data-bs-toggle="pill" data-bs-target="#buyer" type="button" role="tab">
                                <i class="fas fa-shopping-cart me-2"></i>As Buyer
                                <span class="badge bg-light text-dark ms-2"><?php echo count($buyerOrders); ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="seller-tab" data-bs-toggle="pill" data-bs-target="#seller" type="button" role="tab">
                                <i class="fas fa-store me-2"></i>As Seller
                                <span class="badge bg-light text-dark ms-2"><?php echo count($sellerOrders); ?></span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="ordersTabContent">
                        <div class="tab-pane fade show active" id="buyer" role="tabpanel">
                            <?php if (empty($buyerOrders)): ?>
                                <div class="card card-gradient">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-shopping-bag text-muted" style="font-size: 3rem;"></i>
                                        <h4 class="mt-3 text-muted">No orders yet</h4>
                                        <p class="text-muted">Browse our marketplace and find amazing products!</p>
                                        <a href="../products.php" class="btn btn-primary-gradient">
                                            <i class="fas fa-search me-2"></i>Browse Products
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="card card-gradient">
                                    <div class="card-header card-header-gradient">
                                        <h5 class="mb-0">
                                            <i class="fas fa-shopping-cart me-2"></i>Orders placed by you
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-gradient align-middle">
                                                <thead>
                                                    <tr>
                                                        <th>Order #</th>
                                                        <th>Product</th>
                                                        <th>Seller</th>
                                                        <th>Payment</th>
                                                        <th>Total</th>
                                                        <th>Status</th>
                                                        <th>Placed On</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($buyerOrders as $order): ?>
                                                        <tr>
                                                            <td class="fw-bold">#<?php echo $order['id']; ?></td>
                                                            <td>
                                                                <h6 class="mb-0"><?php echo htmlspecialchars($order['title']); ?></h6>
                                                                <small class="text-muted">Qty: <?php echo (int)$order['quantity']; ?></small>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-primary">
                                                                    <?php echo htmlspecialchars($order['seller_name']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                                </span>
                                                            </td>
                                                            <td class="fw-semibold text-warning">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $order['status'] === 'delivered' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'info'); ?>">
                                                                    <?php echo ucfirst($order['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="seller" role="tabpanel">
                            <?php if (empty($sellerOrders)): ?>
                                <div class="card card-gradient">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-store text-muted" style="font-size: 3rem;"></i>
                                        <h4 class="mt-3 text-muted">No sales yet</h4>
                                        <p class="text-muted">Add your first product and start selling today!</p>
                                        <a href="add_product.php" class="btn btn-primary-gradient">
                                            <i class="fas fa-plus me-2"></i>Add Product
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="card card-gradient">
                                    <div class="card-header card-header-gradient">
                                        <h5 class="mb-0">
                                            <i class="fas fa-store me-2"></i>Orders for your products
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-gradient align-middle">
                                                <thead>
                                                    <tr>
                                                        <th>Order #</th>
                                                        <th>Product</th>
                                                        <th>Buyer</th>
                                                        <th>Payment</th>
                                                        <th>Total</th>
                                                        <th>Status</th>
                                                        <th>Placed On</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($sellerOrders as $order): ?>
                                                        <tr>
                                                            <td class="fw-bold">#<?php echo $order['id']; ?></td>
                                                            <td>
                                                                <h6 class="mb-0"><?php echo htmlspecialchars($order['title']); ?></h6>
                                                                <small class="text-muted">Qty: <?php echo (int)$order['quantity']; ?></small>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info text-dark">
                                                                    <?php echo htmlspecialchars($order['buyer_name']); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : ($order['payment_status'] === 'failed' ? 'danger' : 'warning'); ?>">
                                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                                </span>
                                                            </td>
                                                            <td class="fw-semibold text-warning">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $order['status'] === 'delivered' ? 'success' : ($order['status'] === 'pending' ? 'warning' : 'primary'); ?>">
                                                                    <?php echo ucfirst($order['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

