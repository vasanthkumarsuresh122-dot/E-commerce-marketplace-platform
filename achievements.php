<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$badges = getUserBadges($userId);

// Recent activities (fallback simple query if not exposed as function)
$stmt = $pdo->prepare("
    SELECT activity_type, points_earned, description, created_at
    FROM user_activities
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$stmt->execute([$userId]);
$activities = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Achievements - ApexGP</title>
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
                        <li><a href="orders.php">
                            <i class="fas fa-receipt me-2"></i>My Orders
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                        <li><a href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                        <li><a href="achievements.php" class="active">
                            <i class="fas fa-trophy me-2"></i>Achievements
                        </a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-trophy text-warning me-2"></i>My Achievements
                        </h1>
                        <div>
                            <span class="badge bg-warning text-dark me-2">Level: <?php echo (int)$user['level']; ?></span>
                            <span class="badge bg-success">Points: <?php echo (int)$user['points']; ?></span>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card card-gradient h-100">
                                <div class="card-header card-header-gradient">
                                    <h5 class="mb-0"><i class="fas fa-medal me-2"></i>Badges</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($badges)): ?>
                                        <p class="text-muted mb-0">You haven’t earned any badges yet. Keep going!</p>
                                    <?php else: ?>
                                        <div class="row g-3">
                                            <?php foreach ($badges as $badge): ?>
                                                <div class="col-12 d-flex align-items-center p-2 rounded" style="background: rgba(255,255,255,0.05);">
                                                    <i class="<?php echo htmlspecialchars($badge['badge_icon'] ?? 'fas fa-award'); ?> text-warning me-3" style="font-size: 1.5rem;"></i>
                                                    <div>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($badge['badge_name']); ?></div>
                                                        <small class="text-muted"><?php echo date('M j, Y', strtotime($badge['earned_at'])); ?></small>
                                                    </div>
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
                                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Recent Activity</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($activities)): ?>
                                        <p class="text-muted mb-0">No recent activity yet.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($activities as $act): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                                    <div class="me-3">
                                                        <div class="fw-semibold text-capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $act['activity_type'])); ?></div>
                                                        <?php if (!empty($act['description'])): ?>
                                                            <small class="text-muted"><?php echo htmlspecialchars($act['description']); ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="badge bg-success">+<?php echo (int)$act['points_earned']; ?> pts</span>
                                                        <div class="small text-muted"><?php echo date('M j, Y', strtotime($act['created_at'])); ?></div>
                                                    </div>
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

