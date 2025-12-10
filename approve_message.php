<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $messageId = $input['message_id'] ?? null;
    $action = $input['action'] ?? null;
    
    if (!$messageId || !$action) {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit();
    }
    
    global $pdo;
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE messages SET is_approved = TRUE, approved_by = ?, approved_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$_SESSION['user_id'], $messageId]);
        
        if ($result) {
            // Award points to sender for successful message
            $stmt = $pdo->prepare("SELECT sender_id FROM messages WHERE id = ?");
            $stmt->execute([$messageId]);
            $message = $stmt->fetch();
            
            if ($message) {
                addUserActivity($message['sender_id'], 'message_approved', 10, 'Message approved by admin');
            }
            
            echo json_encode(['success' => true, 'message' => 'Message approved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to approve message']);
        }
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $result = $stmt->execute([$messageId]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Message rejected and deleted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject message']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
