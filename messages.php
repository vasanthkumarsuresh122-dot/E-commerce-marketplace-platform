<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);
$sentMessages = getMessages($_SESSION['user_id'], 'sent');
$receivedMessages = getMessages($_SESSION['user_id'], 'received');
$allUsers = [];

// Get all users for messaging (excluding current user)
global $pdo;
$stmt = $pdo->prepare("SELECT id, username, first_name, last_name FROM users WHERE id != ? ORDER BY first_name");
$stmt->execute([$_SESSION['user_id']]);
$allUsers = $stmt->fetchAll();

$error = '';
$success = '';

if ($_POST) {
    $receiver_id = sanitize($_POST['receiver_id']);
    $subject = sanitize($_POST['subject']);
    $content = sanitize($_POST['content']);
    
    if (empty($receiver_id) || empty($subject) || empty($content)) {
        $error = 'Please fill in all fields';
    } else {
        $messageData = [
            'sender_id' => $_SESSION['user_id'],
            'receiver_id' => $receiver_id,
            'subject' => $subject,
            'content' => $content
        ];
        
        if (sendMessage($messageData)) {
            $success = 'Message sent successfully! It will be reviewed by admin before delivery.';
            addUserActivity($_SESSION['user_id'], 'message_sent', 5, 'Message sent to user');
        } else {
            $error = 'Failed to send message. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - ApexGP</title>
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
                        <i class="fas fa-envelope text-primary me-2"></i>Messages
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
                        <li><a href="messages.php" class="active">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                        <li><a href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-envelope text-primary me-2"></i>Messages
                    </h1>

                    <!-- Send Message Form -->
                    <div class="card card-gradient mb-4">
                        <div class="card-header card-header-gradient">
                            <h5 class="mb-0">
                                <i class="fas fa-paper-plane me-2"></i>Send New Message
                            </h5>
                        </div>
                        <div class="card-body">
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

                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">To</label>
                                        <select class="form-control form-control-gradient" name="receiver_id" required>
                                            <option value="">Select User</option>
                                            <?php foreach ($allUsers as $receiver): ?>
                                                <option value="<?php echo $receiver['id']; ?>">
                                                    <?php echo htmlspecialchars($receiver['first_name'] . ' ' . $receiver['last_name'] . ' (@' . $receiver['username'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Subject</label>
                                        <input type="text" class="form-control form-control-gradient" name="subject" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control form-control-gradient" name="content" rows="4" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary-gradient">
                                    <i class="fas fa-paper-plane me-2"></i>Send Message
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Messages Tabs -->
                    <ul class="nav nav-tabs" id="messageTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="received-tab" data-bs-toggle="tab" data-bs-target="#received" type="button" role="tab">
                                <i class="fas fa-inbox me-2"></i>Received (<?php echo count($receivedMessages); ?>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button" role="tab">
                                <i class="fas fa-paper-plane me-2"></i>Sent (<?php echo count($sentMessages); ?>)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="messageTabsContent">
                        <!-- Received Messages -->
                        <div class="tab-pane fade show active" id="received" role="tabpanel">
                            <div class="card card-gradient">
                                <div class="card-body">
                                    <?php if (empty($receivedMessages)): ?>
                                        <div class="text-center text-muted py-5">
                                            <i class="fas fa-inbox text-muted" style="font-size: 4rem;"></i>
                                            <p class="mt-3">No received messages</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($receivedMessages as $message): ?>
                                            <div class="message-card <?php echo $message['is_approved'] ? 'approved' : 'pending'; ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1">
                                                            From: <?php echo htmlspecialchars($message['sender_name']); ?>
                                                            <?php if (!$message['is_approved']): ?>
                                                                <span class="badge bg-warning ms-2">Pending Approval</span>
                                                            <?php endif; ?>
                                                        </h6>
                                                        <h5 class="mb-2"><?php echo htmlspecialchars($message['subject']); ?></h5>
                                                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($message['content'])); ?></p>
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                                                            <?php if ($message['is_approved'] && $message['approved_at']): ?>
                                                                | Approved: <?php echo date('M j, Y g:i A', strtotime($message['approved_at'])); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Sent Messages -->
                        <div class="tab-pane fade" id="sent" role="tabpanel">
                            <div class="card card-gradient">
                                <div class="card-body">
                                    <?php if (empty($sentMessages)): ?>
                                        <div class="text-center text-muted py-5">
                                            <i class="fas fa-paper-plane text-muted" style="font-size: 4rem;"></i>
                                            <p class="mt-3">No sent messages</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($sentMessages as $message): ?>
                                            <div class="message-card <?php echo $message['is_approved'] ? 'approved' : 'pending'; ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1">
                                                            To: <?php echo htmlspecialchars($message['receiver_name']); ?>
                                                            <?php if ($message['is_approved']): ?>
                                                                <span class="badge bg-success ms-2">Approved</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning ms-2">Pending Approval</span>
                                                            <?php endif; ?>
                                                        </h6>
                                                        <h5 class="mb-2"><?php echo htmlspecialchars($message['subject']); ?></h5>
                                                        <p class="mb-2"><?php echo nl2br(htmlspecialchars($message['content'])); ?></p>
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            Sent: <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                                                            <?php if ($message['is_approved'] && $message['approved_at']): ?>
                                                                | Approved: <?php echo date('M j, Y g:i A', strtotime($message['approved_at'])); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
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
