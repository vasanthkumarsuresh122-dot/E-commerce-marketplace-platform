<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$admin = getUserById($_SESSION['user_id']);

$stmt = $pdo->query("
    SELECT 
        o.id AS order_id,
        o.buyer_id,
        o.seller_id,
        o.product_id,
        o.quantity,
        o.total_amount,
        o.payment_status,
        o.status AS order_status,
        o.created_at,
        u.username AS buyer_name,
        u.email AS buyer_email,
        us.username AS seller_name,
        p.title AS product_title,
        t.id AS transaction_id,
        t.status AS txn_status,
        t.amount AS txn_amount,
        t.created_at AS txn_created_at
    FROM orders o
    JOIN users u ON o.buyer_id = u.id
    JOIN products p ON o.product_id = p.id
    JOIN users us ON p.seller_id = us.id
    LEFT JOIN transactions t ON t.order_id = o.id
    WHERE o.payment_status = 'paid' AND o.status = 'pending'
    ORDER BY o.created_at DESC
");
$pendingPayments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Payments - ApexGP Admin</title>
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
                    <i class="fas fa-user-shield me-1"></i>Welcome, <?php echo htmlspecialchars($admin['first_name']); ?>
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
                        <li><a href="analytics.php">
                            <i class="fas fa-chart-bar me-2"></i>Analytics
                        </a></li>
                        <li><a href="payments.php" class="active">
                            <i class="fas fa-credit-card me-2"></i>Approve Payments
                        </a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-credit-card text-warning me-2"></i>Approve Payments
                        </h1>
                        <span class="badge bg-warning">Pending: <?php echo count($pendingPayments); ?></span>
                    </div>

                    <?php if (empty($pendingPayments)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                                <h4 class="mt-3 text-muted">No pending payments</h4>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card card-gradient">
                            <div class="card-header card-header-gradient">
                                <h5 class="mb-0">
                                    <i class="fas fa-list me-2"></i>Payments awaiting approval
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
                                                <th>Seller</th>
                                                <th>Amount</th>
                                                <th>Transaction</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pendingPayments as $pay): ?>
                                                <tr>
                                                    <td class="fw-semibold">#<?php echo $pay['order_id']; ?></td>
                                                    <td>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($pay['product_title']); ?></h6>
                                                        <small class="text-muted">Qty: <?php echo (int)$pay['quantity']; ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info text-dark">
                                                            <?php echo htmlspecialchars($pay['buyer_name']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-primary">
                                                            <?php echo htmlspecialchars($pay['seller_name']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="fw-semibold text-warning">₹<?php echo number_format($pay['total_amount'], 2); ?></td>
                                                    <td>
                                                        <?php if ($pay['transaction_id']): ?>
                                                            <small class="text-muted">
                                                                #<?php echo $pay['transaction_id']; ?> (<?php echo htmlspecialchars($pay['txn_status']); ?>)
                                                            </small>
                                                        <?php else: ?>
                                                            <small class="text-muted">N/A</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-success" onclick="approvePayment(<?php echo $pay['order_id']; ?>)">
                                                                <i class="fas fa-check me-1"></i>Approve
                                                            </button>
                                                            <button class="btn btn-danger" onclick="rejectPayment(<?php echo $pay['order_id']; ?>)">
                                                                <i class="fas fa-times me-1"></i>Reject
                                                            </button>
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

    <script>
        function approvePayment(orderId) {
            if (!confirm('Approve payment for order #' + orderId + '?')) return;
            fetch('approve_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: orderId, action: 'approve' })
            })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); });
        }
        function rejectPayment(orderId) {
            if (!confirm('Reject payment for order #' + orderId + '?')) return;
            fetch('approve_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: orderId, action: 'reject' })
            })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

