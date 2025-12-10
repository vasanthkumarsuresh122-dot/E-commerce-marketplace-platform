<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);

// Get products pending verification
global $pdo;
$stmt = $pdo->query("
    SELECT p.*, 
           u.username as seller_name, 
           c.name as category_name,
           oc.first_name AS offline_checker_first_name,
           oc.username AS offline_checker_username
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN users oc ON p.offline_checker_id = oc.id
    WHERE p.status = 'pending_verification' 
    ORDER BY p.created_at ASC
");
$pendingProducts = $stmt->fetchAll();

// Potential offline checkers (all non-admin users)
$checkerStmt = $pdo->query("SELECT id, first_name, username FROM users WHERE role = 'user' ORDER BY first_name, username");
$offlineCheckers = $checkerStmt->fetchAll();

$error = '';
$success = '';

if ($_POST) {
    $productId = sanitize($_POST['product_id']);
    $action = sanitize($_POST['action']);
    $notes = sanitize($_POST['notes'] ?? '');
    
    if ($action === 'assign_checker') {
        $checkerId = sanitize($_POST['offline_checker_id'] ?? '');
        if (empty($checkerId)) {
            $error = 'Please select a checker to assign.';
        } else {
            if (assignOfflineChecker($productId, $checkerId)) {
                $success = 'Offline checker assigned successfully.';
            } else {
                $error = 'Failed to assign offline checker. Please try again.';
            }
        }
    } elseif ($action === 'approve') {
        // Ensure offline check is completed before final approval
        $pStmt = $pdo->prepare("SELECT offline_checked FROM products WHERE id = ?");
        $pStmt->execute([$productId]);
        $pRow = $pStmt->fetch();

        if ($pRow && !$pRow['offline_checked']) {
            $error = 'This product has not been checked offline yet. Please wait for the offline checker.';
        } else {
            if (updateProductVerification($productId, true, $_SESSION['user_id'], $notes)) {
                $success = 'Product approved and verified successfully!';
                // Award points to seller
                $product = getProductById($productId);
                if ($product) {
                    addUserActivity($product['seller_id'], 'product_verified', 50, 'Product verified by admin');
                }
            } else {
                $error = 'Failed to approve product. Please try again.';
            }
        }
    } elseif ($action === 'reject') {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
        if ($stmt->execute([$productId])) {
            $success = 'Product rejected successfully!';
        } else {
            $error = 'Failed to reject product. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quality Verification - ApexGP Admin</title>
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
                        <i class="fas fa-shield-alt text-primary me-2"></i>Verification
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
                        <li><a href="verification.php" class="active">
                            <i class="fas fa-shield-alt me-2"></i>Quality Verification
                        </a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-shield-alt text-primary me-2"></i>Quality Verification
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

                    <!-- Stats -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="stats-card warning">
                                <div class="stats-number text-warning"><?php echo count($pendingProducts); ?></div>
                                <div class="stats-label">Pending Verification</div>
                                <i class="fas fa-clock text-warning mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stats-card success">
                                <div class="stats-number text-success">0</div>
                                <div class="stats-label">Verified Today</div>
                                <i class="fas fa-check text-success mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="stats-card info">
                                <div class="stats-number text-info">0</div>
                                <div class="stats-label">Rejected Today</div>
                                <i class="fas fa-times text-info mt-2" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Products -->
                    <?php if (empty($pendingProducts)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No products pending verification</h4>
                                <p class="text-muted">All products have been reviewed!</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card card-gradient">
                            <div class="card-header card-header-gradient">
                                <h5 class="mb-0">
                                    <i class="fas fa-clock me-2"></i>Products Pending Verification
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($pendingProducts as $product): ?>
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
                                                        <strong>Condition:</strong> <?php echo $product['condition_rating']; ?>/5
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Price:</strong> $<?php echo number_format($product['price'], 2); ?>
                                                    </p>
                                                    <p class="text-muted mb-2">
                                                        <strong>Offline Checker:</strong>
                                                        <?php if ($product['offline_checker_id']): ?>
                                                            <?php echo htmlspecialchars($product['offline_checker_first_name'] ?? $product['offline_checker_username']); ?>
                                                            <?php if ($product['offline_checked']): ?>
                                                                <span class="badge bg-success ms-1">Checked</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning text-dark ms-1">Pending Offline Check</span>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Not Assigned</span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <?php if ($product['offline_checked'] && !empty($product['offline_check_notes'])): ?>
                                                        <p class="text-muted mb-2">
                                                            <strong>Checker Notes:</strong><br>
                                                            <?php echo nl2br(htmlspecialchars($product['offline_check_notes'])); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    <?php if ($product['offline_checked'] && $product['offline_checked_at']): ?>
                                                        <p class="text-muted mb-2">
                                                            <strong>Checked At:</strong> <?php echo date('M j, Y g:i A', strtotime($product['offline_checked_at'])); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    <p class="mb-0">
                                                        <strong>Description:</strong><br>
                                                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                                                    </p>
                                                </div>
                                                <div class="col-md-3">
                                                    <form method="POST">
                                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                        <div class="mb-2">
                                                            <label class="form-label">Assign Offline Checker</label>
                                                            <select name="offline_checker_id" class="form-select form-control-gradient form-select-sm">
                                                                <option value="">Select checker</option>
                                                                <?php foreach ($offlineCheckers as $checker): ?>
                                                                    <option value="<?php echo $checker['id']; ?>" <?php echo ($product['offline_checker_id'] == $checker['id']) ? 'selected' : ''; ?>>
                                                                        <?php echo htmlspecialchars($checker['first_name'] ?: $checker['username']); ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mt-2">
                                                            <label class="form-label">Verification Notes:</label>
                                                            <textarea class="form-control form-control-gradient" name="notes" rows="3" placeholder="Add verification notes..."></textarea>
                                                        </div>
                                                        <div class="d-grid gap-2 mt-3">
                                                            <button type="submit" name="action" value="assign_checker" class="btn btn-info-gradient w-100">
                                                                <i class="fas fa-user-check me-2"></i>Assign Checker
                                                            </button>
                                                            <button type="submit" name="action" value="approve" class="btn btn-success-gradient w-100" <?php echo !$product['offline_checked'] ? 'disabled' : ''; ?>>
                                                                <i class="fas fa-check me-2"></i>Approve & Verify
                                                            </button>
                                                            <button type="submit" name="action" value="reject" class="btn btn-danger-gradient w-100">
                                                                <i class="fas fa-times me-2"></i>Reject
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
