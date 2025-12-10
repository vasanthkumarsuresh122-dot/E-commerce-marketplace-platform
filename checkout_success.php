<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$successData = $_SESSION['checkout_success'] ?? null;

if (!$successData || empty($successData['order_ids'])) {
    redirect('cart.php');
}

$orderIds = array_map('intval', $successData['order_ids']);
$grossTotal = $successData['gross_total'] ?? 0;
$netTotal = $successData['net_total'] ?? $grossTotal;
$discountAmount = $successData['discount_amount'] ?? 0;
$removedProducts = $successData['removed_products'] ?? [];
$adjustedProducts = $successData['adjusted_products'] ?? [];

unset($_SESSION['checkout_success']);

$allOrders = getOrders($userId);
$orders = array_values(array_filter($allOrders, function ($order) use ($orderIds) {
    return in_array($order['id'], $orderIds, true);
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - ApexGP</title>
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
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link active" href="checkout_success.php">Payment Success</a>
                <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 offset-lg-2">
                <div class="card shadow-lg border-0">
                    <div class="card-body text-center p-5">
                        <div class="text-success mb-3">
                            <i class="fas fa-check-circle fa-4x"></i>
                        </div>
                        <h1 class="h3 mb-3">Payment Successful!</h1>
                        <p class="text-muted mb-4">
                            Thank you, <?php echo htmlspecialchars($user['first_name']); ?>.
                            Your payment has been processed and your order is now confirmed.
                        </p>
                        <div class="mb-4">
                            <div class="d-flex justify-content-center">
                                <div class="me-4 text-start">
                                    <p class="mb-1"><strong>Order IDs:</strong></p>
                                    <p class="mb-1"><strong>Amount Paid:</strong></p>
                                    <?php if ($discountAmount > 0): ?>
                                        <p class="mb-1 text-success"><strong>Discount Applied:</strong></p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-start">
                                    <p class="mb-1">
                                        <?php echo implode(', ', array_map('intval', $orderIds)); ?>
                                    </p>
                                    <p class="mb-1 text-warning fw-semibold">
                                        ₹<?php echo number_format($netTotal, 2); ?>
                                    </p>
                                    <?php if ($discountAmount > 0): ?>
                                        <p class="mb-1 text-success">- ₹<?php echo number_format($discountAmount, 2); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($orders)): ?>
                            <div class="table-responsive mb-4">
                                <table class="table table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><?php echo $order['id']; ?></td>
                                                <td><?php echo htmlspecialchars($order['title']); ?></td>
                                                <td><?php echo (int)$order['quantity']; ?></td>
                                                <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge bg-success text-uppercase"><?php echo htmlspecialchars($order['status']); ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($removedProducts)): ?>
                            <div class="alert alert-warning text-start">
                                <strong>Out of stock:</strong>
                                The following items were removed from your cart because they are no longer available:
                                <ul class="mb-0">
                                    <?php foreach ($removedProducts as $title): ?>
                                        <li><?php echo htmlspecialchars($title); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($adjustedProducts)): ?>
                            <div class="alert alert-info text-start">
                                <strong>Quantity adjusted:</strong>
                                We reduced the quantity for these items to match the available stock:
                                <ul class="mb-0">
                                    <?php foreach ($adjustedProducts as $title): ?>
                                        <li><?php echo htmlspecialchars($title); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-center gap-3">
                            <a href="user/orders.php" class="btn btn-primary">
                                <i class="fas fa-receipt me-2"></i>View My Orders
                            </a>
                            <a href="products.php" class="btn btn-outline-primary">
                                <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

