<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$admin = getUserById($_SESSION['user_id']);

$stmt = $pdo->query("
    SELECT id, username, email, role, points, level, is_verified, created_at, updated_at
    FROM users
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - ApexGP</title>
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
                        <li><a href="users.php" class="active">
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
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="dashboard-header mb-0">
                            <i class="fas fa-users text-primary me-2"></i>Manage Users
                        </h1>
                        <span class="badge bg-primary">Total: <?php echo count($users); ?></span>
                    </div>

                    <?php if (empty($users)): ?>
                        <div class="card card-gradient">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-users-slash text-muted" style="font-size: 3rem;"></i>
                                <h4 class="mt-3 text-muted">No users found</h4>
                                <p class="text-muted">User accounts will appear here as soon as they sign up.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="card card-gradient">
                            <div class="card-header card-header-gradient">
                                <h5 class="mb-0">
                                    <i class="fas fa-list me-2"></i>All Users
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-gradient align-middle">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>User</th>
                                                <th>Role</th>
                                                <th>Stats</th>
                                                <th>Verification</th>
                                                <th>Joined</th>
                                                <th>Updated</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users as $userRow): ?>
                                                <tr>
                                                    <td><?php echo $userRow['id']; ?></td>
                                                    <td>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($userRow['username']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($userRow['email']); ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $userRow['role'] === 'admin' ? 'danger' : 'secondary'; ?>">
                                                            <?php echo ucfirst($userRow['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="small">
                                                            <span class="badge bg-info text-dark me-1">Points: <?php echo (int)$userRow['points']; ?></span>
                                                            <span class="badge bg-warning text-dark">Level: <?php echo (int)$userRow['level']; ?></span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if ($userRow['is_verified']): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check me-1"></i>Verified
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning text-dark">
                                                                <i class="fas fa-clock me-1"></i>Pending
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($userRow['created_at'])); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($userRow['updated_at'])); ?></td>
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

