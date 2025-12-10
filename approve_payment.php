<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$orderId = isset($payload['order_id']) ? (int)$payload['order_id'] : 0;
$action = $payload['action'] ?? '';

if ($orderId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT o.*, u.username AS buyer_name, u.id AS buyer_id, p.title, p.seller_id
        FROM orders o
        JOIN users u ON o.buyer_id = u.id
        JOIN products p ON o.product_id = p.id
        WHERE o.id = ?
        FOR UPDATE
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        throw new Exception('Order not found');
    }

    if ($action === 'approve') {
        // Approve payment: confirm order
        $update = $pdo->prepare("UPDATE orders SET status = 'confirmed', payment_status = 'paid' WHERE id = ?");
        $update->execute([$orderId]);

        createNotification(
            $order['buyer_id'],
            'order_update',
            'Payment Approved',
            'Your payment for order #' . $orderId . ' has been approved.',
            $orderId,
            'order'
        );

        createNotification(
            $order['seller_id'],
            'order_update',
            'New Confirmed Order',
            'Order #' . $orderId . ' is now confirmed and ready to fulfill.',
            $orderId,
            'order'
        );

        // Also send an in-app message to the buyer (auto-approved)
        $msg = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, content, is_approved, approved_by, approved_at)
            VALUES (?, ?, ?, ?, TRUE, ?, NOW())
        ");
        $msg->execute([
            $_SESSION['user_id'],
            $order['buyer_id'],
            'Payment Approved - Order #' . $orderId,
            'Hello ' . $order['buyer_name'] . ', your payment for order #' . $orderId . ' has been approved. Thank you for shopping with us!',
            $_SESSION['user_id']
        ]);
    } else {
        // Reject payment: cancel order and mark payment failed
        $update = $pdo->prepare("UPDATE orders SET status = 'cancelled', payment_status = 'failed' WHERE id = ?");
        $update->execute([$orderId]);

        createNotification(
            $order['buyer_id'],
            'order_update',
            'Payment Rejected',
            'Your payment for order #' . $orderId . ' was rejected. Please contact support.',
            $orderId,
            'order'
        );

        // Also notify via in-app message (auto-approved)
        $msg = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, content, is_approved, approved_by, approved_at)
            VALUES (?, ?, ?, ?, TRUE, ?, NOW())
        ");
        $msg->execute([
            $_SESSION['user_id'],
            $order['buyer_id'],
            'Payment Rejected - Order #' . $orderId,
            'Hello ' . $order['buyer_name'] . ', unfortunately your payment for order #' . $orderId . ' was rejected. Please contact support or try again.',
            $_SESSION['user_id']
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

