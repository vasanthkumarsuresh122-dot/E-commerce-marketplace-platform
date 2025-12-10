<?php
require_once __DIR__ . '/../config/database.php';

// User functions
function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function createUser($data) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, first_name, last_name) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$data['username'], $data['email'], $data['password'], $data['first_name'], $data['last_name']]);
}

function updateUserPoints($userId, $points) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?");
    return $stmt->execute([$points, $userId]);
}

function getUserLevel($points) {
    if ($points >= 10000) return 10;
    if ($points >= 8000) return 9;
    if ($points >= 6000) return 8;
    if ($points >= 4000) return 7;
    if ($points >= 3000) return 6;
    if ($points >= 2000) return 5;
    if ($points >= 1500) return 4;
    if ($points >= 1000) return 3;
    if ($points >= 500) return 2;
    return 1;
}

// Product functions
function getProducts($limit = 20, $offset = 0) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as seller_name, c.name as category_name, c.color as category_color
        FROM products p 
        JOIN users u ON p.seller_id = u.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active' 
        ORDER BY p.created_at DESC 
        LIMIT " . intval($limit) . " OFFSET " . intval($offset) . "
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

function getProductById($id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, 
               u.username as seller_name, 
               u.email as seller_email, 
               u.points as seller_points,
               u.level as seller_level,
               c.name as category_name
        FROM products p 
        JOIN users u ON p.seller_id = u.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createProduct($data) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO products (title, description, price, category_id, seller_id, product_type, condition_rating, images) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$data['title'], $data['description'], $data['price'], $data['category_id'], $data['seller_id'], $data['product_type'], $data['condition_rating'], $data['images']]);
}

function getCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    return $stmt->fetchAll();
}

// Message functions
function getMessages($userId, $type = 'received') {
    global $pdo;
    if ($type === 'sent') {
        $stmt = $pdo->prepare("
            SELECT m.*, u.username as receiver_name 
            FROM messages m 
            JOIN users u ON m.receiver_id = u.id 
            WHERE m.sender_id = ? 
            ORDER BY m.created_at DESC
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT m.*, u.username as sender_name 
            FROM messages m 
            JOIN users u ON m.sender_id = u.id 
            WHERE m.receiver_id = ? 
            ORDER BY m.created_at DESC
        ");
    }
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function sendMessage($data) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, content) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$data['sender_id'], $data['receiver_id'], $data['subject'], $data['content']]);
}

function approveMessage($messageId, $adminId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE messages SET is_approved = TRUE, approved_by = ?, approved_at = NOW() WHERE id = ?");
    return $stmt->execute([$adminId, $messageId]);
}

function getPendingMessages() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT m.*, u1.username as sender_name, u2.username as receiver_name 
        FROM messages m 
        JOIN users u1 ON m.sender_id = u1.id 
        JOIN users u2 ON m.receiver_id = u2.id 
        WHERE m.is_approved = FALSE 
        ORDER BY m.created_at DESC
    ");
    return $stmt->fetchAll();
}

// Gamification functions
function addUserActivity($userId, $activityType, $points, $description = '') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, points_earned, description) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $activityType, $points, $description]);
    updateUserPoints($userId, $points);
}

function getUserBadges($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM user_badges WHERE user_id = ? ORDER BY earned_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function awardBadge($userId, $badgeName, $badgeIcon) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO user_badges (user_id, badge_name, badge_icon) VALUES (?, ?, ?)");
    return $stmt->execute([$userId, $badgeName, $badgeIcon]);
}

// Quality verification functions
function createQualityVerification($productId, $aiScore) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO quality_verifications (product_id, ai_score) VALUES (?, ?)");
    return $stmt->execute([$productId, $aiScore]);
}

function updateProductVerification($productId, $verified, $adminId, $notes = '') {
    global $pdo;
    $pdo->beginTransaction();
    
    // When verified, also activate the product; otherwise keep it pending_verification
    $newStatus = $verified ? 'active' : 'pending_verification';
    $stmt = $pdo->prepare("UPDATE products SET quality_verified = ?, verification_score = ?, status = ? WHERE id = ?");
    $stmt->execute([$verified, $verified ? 1.0 : 0.0, $newStatus, $productId]);
    
    $stmt = $pdo->prepare("UPDATE quality_verifications SET human_verified = ?, verified_by = ?, verification_notes = ? WHERE product_id = ?");
    $stmt->execute([$verified, $adminId, $notes, $productId]);
    
    $pdo->commit();
    return true;
}

function ensureOfflineCheckColumns() {
    static $checked = false;
    if ($checked) {
        return;
    }

    global $pdo;
    $columns = [
        'offline_checker_id' => "ADD COLUMN offline_checker_id INT NULL",
        'offline_checked' => "ADD COLUMN offline_checked BOOLEAN DEFAULT FALSE",
        'offline_checked_at' => "ADD COLUMN offline_checked_at TIMESTAMP NULL",
        'offline_check_notes' => "ADD COLUMN offline_check_notes TEXT",
        'offline_check_rewarded' => "ADD COLUMN offline_check_rewarded BOOLEAN DEFAULT FALSE"
    ];

    $missing = [];
    foreach ($columns as $name => $definition) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS cnt
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'products'
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$name]);
        $row = $stmt->fetch();
        if (!$row || (int)$row['cnt'] === 0) {
            $missing[$name] = $definition;
        }
    }

    if (!empty($missing)) {
        $alterParts = array_values($missing);
        $sql = "ALTER TABLE products " . implode(', ', $alterParts);
        $pdo->exec($sql);
    }

    $constraintStmt = $pdo->query("
        SELECT COUNT(*) AS cnt
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'products'
          AND CONSTRAINT_NAME = 'fk_products_offline_checker'
    ");
    $constraintRow = $constraintStmt->fetch();
    if (!$constraintRow || (int)$constraintRow['cnt'] === 0) {
        $pdo->exec("
            ALTER TABLE products
            ADD CONSTRAINT fk_products_offline_checker
            FOREIGN KEY (offline_checker_id) REFERENCES users(id) ON DELETE SET NULL
        ");
    }

    $checked = true;
}

// Offline product check workflow
function assignOfflineChecker($productId, $checkerId) {
    ensureOfflineCheckColumns();
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE products
        SET offline_checker_id = ?, offline_checked = FALSE, offline_checked_at = NULL, offline_check_notes = NULL, offline_check_rewarded = FALSE
        WHERE id = ?
    ");
    return $stmt->execute([$checkerId, $productId]);
}

function markProductOfflineChecked($productId, $checkerId, $notes = '') {
    ensureOfflineCheckColumns();
    global $pdo;

    // Ensure the product is assigned to this checker
    $stmt = $pdo->prepare("SELECT seller_id, offline_checker_id, offline_checked, title FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product || (int)$product['offline_checker_id'] !== (int)$checkerId) {
        return false;
    }

    if ($product['offline_checked']) {
        return true;
    }

    $pdo->beginTransaction();

    $update = $pdo->prepare("
        UPDATE products
        SET offline_checked = TRUE,
            offline_checked_at = CURRENT_TIMESTAMP,
            offline_check_notes = ?,
            offline_check_rewarded = TRUE
        WHERE id = ?
    ");
    $update->execute([$notes, $productId]);

    // Reward the offline checker
    addUserActivity($checkerId, 'offline_check_completed', 30, 'Completed offline product verification');

    $checker = getUserById($checkerId);
    $checkerName = $checker ? trim(($checker['first_name'] ?? '') . ' ' . ($checker['last_name'] ?? '')) : 'Offline Checker';
    $checkerName = $checkerName ?: ($checker['username'] ?? 'Offline Checker');
    $productTitle = $product['title'] ?? 'Product';

    // Notify all admins that the product is ready for final approval
    $adminStmt = $pdo->query("SELECT id FROM users WHERE role = 'admin'");
    $admins = $adminStmt->fetchAll();
    foreach ($admins as $admin) {
        $messageBody = "Offline checker {$checkerName} reviewed '{$productTitle}' and marked it ready for final approval.\n";
        if (!empty($notes)) {
            $messageBody .= "Notes: {$notes}\n";
        }

        createNotification(
            $admin['id'],
            'system',
            'Product ready for approval',
            $messageBody,
            $productId,
            'product'
        );

        $msgStmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, content, is_approved, approved_by, approved_at)
            VALUES (?, ?, ?, ?, TRUE, ?, NOW())
        ");
        $subject = 'Offline Check Completed - ' . $productTitle;
        $msgStmt->execute([
            $checkerId,
            $admin['id'],
            $subject,
            $messageBody,
            $checkerId
        ]);

        sendUserEmail($admin['id'], $subject, $messageBody);
    }

    $pdo->commit();
    return true;
}

function getOfflineCheckAssignments($checkerId) {
    ensureOfflineCheckColumns();
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.*, u.username AS seller_name, c.name AS category_name
        FROM products p
        JOIN users u ON p.seller_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.offline_checker_id = ? AND p.status = 'pending_verification' AND p.offline_checked = FALSE
        ORDER BY p.created_at ASC
    ");
    $stmt->execute([$checkerId]);
    return $stmt->fetchAll();
}

function getProductsReadyForApproval($limit = 5) {
    ensureOfflineCheckColumns();
    global $pdo;
    $limit = (int)$limit;
    if ($limit <= 0) {
        $limit = 5;
    }
    $sql = "
        SELECT p.*, 
               u.username AS seller_name,
               oc.first_name AS offline_checker_first_name,
               oc.username AS offline_checker_username,
               oc.id AS offline_checker_id
        FROM products p
        JOIN users u ON p.seller_id = u.id
        LEFT JOIN users oc ON p.offline_checker_id = oc.id
        WHERE p.status = 'pending_verification' AND p.offline_checked = TRUE
        ORDER BY p.offline_checked_at DESC
        LIMIT {$limit}
    ";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

// Dashboard statistics
function getDashboardStats($userId = null, $role = 'user') {
    global $pdo;
    
    if ($role === 'admin') {
        $stats = [];
        
        // Total users
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
        $stats['total_users'] = $stmt->fetch()['count'];
        
        // Total products
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
        $stats['total_products'] = $stmt->fetch()['count'];
        
        // Pending verifications
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'pending_verification'");
        $stats['pending_verifications'] = $stmt->fetch()['count'];
        
        // Pending messages
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM messages WHERE is_approved = FALSE");
        $stats['pending_messages'] = $stmt->fetch()['count'];
        
        return $stats;
    } else {
        $stats = [];
        
        // User's products
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE seller_id = ?");
        $stmt->execute([$userId]);
        $stats['my_products'] = $stmt->fetch()['count'];
        
        // User's messages
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE sender_id = ? OR receiver_id = ?");
        $stmt->execute([$userId, $userId]);
        $stats['my_messages'] = $stmt->fetch()['count'];
        
        // User's points
        $user = getUserById($userId);
        $stats['points'] = $user['points'];
        $stats['level'] = getUserLevel($user['points']);
        
        return $stats;
    }
}

// Utility functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// ==============================================
// CART FUNCTIONS
// ==============================================

function addToCart($userId, $productId, $quantity = 1) {
    global $pdo;
    
    // Check if product exists and is active
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$productId]);
    if (!$stmt->fetch()) {
        return false;
    }
    
    // Check if item already exists in cart
    $stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing cart item
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND product_id = ?");
        return $stmt->execute([$quantity, $userId, $productId]);
    } else {
        // Add new item to cart
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        return $stmt->execute([$userId, $productId, $quantity]);
    }
}

function getCartItems($userId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, p.title, p.price, p.images, p.stock_quantity, p.seller_id AS seller_id, u.username as seller_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN users u ON p.seller_id = u.id
        WHERE c.user_id = ? AND p.status = 'active'
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function removeFromCart($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    return $stmt->execute([$userId, $productId]);
}

function updateCartQuantity($userId, $productId, $quantity) {
    global $pdo;
    if ($quantity <= 0) {
        return removeFromCart($userId, $productId);
    }
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND product_id = ?");
    return $stmt->execute([$quantity, $userId, $productId]);
}

function clearCart($userId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    return $stmt->execute([$userId]);
}

function getCartTotal($userId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT SUM(c.quantity * p.price) as total
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ? AND p.status = 'active'
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

// ==============================================
// ORDER FUNCTIONS
// ==============================================

function createOrder($orderData) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO orders (buyer_id, seller_id, product_id, quantity, total_amount, shipping_address, billing_address, payment_status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $orderData['buyer_id'],
        $orderData['seller_id'],
        $orderData['product_id'],
        $orderData['quantity'],
        $orderData['total_amount'],
        $orderData['shipping_address'],
        $orderData['billing_address'],
        $orderData['payment_status'],
        $orderData['notes'] ?? ''
    ]);
}

function getOrders($userId, $type = 'buyer') {
    global $pdo;
    if ($type === 'seller') {
        $stmt = $pdo->prepare("
            SELECT o.*, p.title, p.images, u.username as buyer_name, u.email as buyer_email
            FROM orders o
            JOIN products p ON o.product_id = p.id
            JOIN users u ON o.buyer_id = u.id
            WHERE o.seller_id = ?
            ORDER BY o.created_at DESC
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT o.*, p.title, p.images, u.username as seller_name, u.email as seller_email
            FROM orders o
            JOIN products p ON o.product_id = p.id
            JOIN users u ON o.seller_id = u.id
            WHERE o.buyer_id = ?
            ORDER BY o.created_at DESC
        ");
    }
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function updateOrderStatus($orderId, $status, $notes = '') {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    return $stmt->execute([$status, $notes, $orderId]);
}

// ==============================================
// PRODUCT VIEW & FAVORITE FUNCTIONS
// ==============================================

function trackProductView($productId, $userId = null) {
    global $pdo;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $pdo->prepare("
        INSERT INTO product_views (product_id, user_id, ip_address, user_agent)
        VALUES (?, ?, ?, ?)
    ");
    return $stmt->execute([$productId, $userId, $ipAddress, $userAgent]);
}

function addToFavorites($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT IGNORE INTO product_favorites (user_id, product_id) VALUES (?, ?)");
    return $stmt->execute([$userId, $productId]);
}

function removeFromFavorites($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM product_favorites WHERE user_id = ? AND product_id = ?");
    return $stmt->execute([$userId, $productId]);
}

function getUserFavorites($userId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT f.*, p.title, p.price, p.images, p.status, u.username as seller_name
        FROM product_favorites f
        JOIN products p ON f.product_id = p.id
        JOIN users u ON p.seller_id = u.id
        WHERE f.user_id = ? AND p.status = 'active'
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function isProductFavorited($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM product_favorites WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    return $stmt->fetch() !== false;
}

// ==============================================
// PRICE WATCH & PREDICTION
// ==============================================
function watchProduct($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT IGNORE INTO product_watchlist (user_id, product_id) VALUES (?, ?)");
    return $stmt->execute([$userId, $productId]);
}

function unwatchProduct($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM product_watchlist WHERE user_id = ? AND product_id = ?");
    return $stmt->execute([$userId, $productId]);
}

function isWatchingProduct($userId, $productId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM product_watchlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    return $stmt->fetch() !== false;
}

function getPriceDropPrediction($productId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT new_price, old_price, changed_at
        FROM product_price_history
        WHERE product_id = ?
        ORDER BY changed_at DESC
        LIMIT 5
    ");
    $stmt->execute([$productId]);
    $rows = $stmt->fetchAll();
    if (count($rows) < 2) {
        return ['likely' => false, 'confidence' => 0, 'message' => 'Not enough data'];
    }
    $drops = 0;
    $sumDelta = 0.0;
    foreach ($rows as $r) {
        $delta = (float)$r['new_price'] - (float)$r['old_price'];
        $sumDelta += $delta;
        if ($delta < 0) $drops++;
    }
    $avgDelta = $sumDelta / count($rows);
    $likely = ($drops >= 2 && $avgDelta < 0);
    $confidence = min(100, max(0, (int)(($drops / count($rows)) * 100)));
    $msg = $likely ? 'Price trending down' : 'Stable/insufficient trend';
    return ['likely' => $likely, 'confidence' => $confidence, 'message' => $msg];
}
// ==============================================
// REVIEW FUNCTIONS
// ==============================================

function addProductReview($reviewData) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO product_reviews (product_id, user_id, order_id, rating, title, review_text, is_verified_purchase)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $reviewData['product_id'],
        $reviewData['user_id'],
        $reviewData['order_id'] ?? null,
        $reviewData['rating'],
        $reviewData['title'],
        $reviewData['review_text'],
        $reviewData['is_verified_purchase'] ?? false
    ]);
}

function getProductReviews($productId, $approvedOnly = true) {
    global $pdo;
    $whereClause = "WHERE product_id = ?";
    $params = [$productId];
    
    if ($approvedOnly) {
        $whereClause .= " AND is_approved = TRUE";
    }
    
    $stmt = $pdo->prepare("
        SELECT r.*, u.username, u.avatar
        FROM product_reviews r
        JOIN users u ON r.user_id = u.id
        $whereClause
        ORDER BY r.created_at DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductAverageRating($productId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT AVG(rating) as average_rating, COUNT(*) as review_count
        FROM product_reviews
        WHERE product_id = ? AND is_approved = TRUE
    ");
    $stmt->execute([$productId]);
    return $stmt->fetch();
}

// ==============================================
// NOTIFICATION FUNCTIONS
// ==============================================

function createNotification($userId, $type, $title, $message, $relatedId = null, $relatedType = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, related_id, related_type)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$userId, $type, $title, $message, $relatedId, $relatedType]);
}

function sendUserEmail($userId, $subject, $message) {
    $user = getUserById($userId);
    if (!$user) {
        return false;
    }

    $email = $user['email'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = "From: noreply@apexgp.com\r\n";
    $headers .= "Reply-To: support@apexgp.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    return @mail($email, $subject, $message, $headers);
}

function getUserNotifications($userId, $unreadOnly = false) {
    global $pdo;
    $whereClause = "WHERE user_id = ?";
    $params = [$userId];
    
    if ($unreadOnly) {
        $whereClause .= " AND is_read = FALSE";
    }
    
    $stmt = $pdo->prepare("
        SELECT * FROM notifications
        $whereClause
        ORDER BY created_at DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function markNotificationAsRead($notificationId, $userId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    return $stmt->execute([$notificationId, $userId]);
}

function markAllNotificationsAsRead($userId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    return $stmt->execute([$userId]);
}

// ==============================================
// PAYMENT FUNCTIONS
// ==============================================

function addPaymentMethod($userId, $methodData) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO payment_methods (user_id, method_type, card_number, card_holder_name, expiry_date, is_default)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $userId,
        $methodData['method_type'],
        $methodData['card_number'],
        $methodData['card_holder_name'],
        $methodData['expiry_date'],
        $methodData['is_default'] ?? false
    ]);
}

function getUserPaymentMethods($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE user_id = ? AND is_active = TRUE ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function createTransaction($transactionData) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO transactions (order_id, payment_method_id, transaction_id, amount, currency, status, payment_gateway, gateway_response)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $transactionData['order_id'],
        $transactionData['payment_method_id'] ?? null,
        $transactionData['transaction_id'],
        $transactionData['amount'],
        $transactionData['currency'] ?? 'INR',
        $transactionData['status'],
        $transactionData['payment_gateway'] ?? 'manual',
        $transactionData['gateway_response'] ?? null
    ]);
}

// ==============================================
// ENHANCED PRODUCT FUNCTIONS
// ==============================================

function updateProduct($productId, $productData) {
    global $pdo;

    // Capture old price and details for history and messaging
    $oldStmt = $pdo->prepare("SELECT price, seller_id, title FROM products WHERE id = ?");
    $oldStmt->execute([$productId]);
    $before = $oldStmt->fetch();
    $oldPrice = $before ? (float)$before['price'] : null;
    $sellerId = $before ? (int)$before['seller_id'] : null;
    $productTitle = $before ? $before['title'] : 'Product';
    $newPrice = isset($productData['price']) ? (float)$productData['price'] : null;

    $stmt = $pdo->prepare("
        UPDATE products SET 
            title = ?, description = ?, price = ?, category_id = ?, 
            product_type = ?, condition_rating = ?, stock_quantity = ?,
            brand = ?, model = ?, sku = ?, tags = ?, shipping_info = ?, return_policy = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $ok = $stmt->execute([
        $productData['title'],
        $productData['description'],
        $productData['price'],
        $productData['category_id'],
        $productData['product_type'],
        $productData['condition_rating'],
        $productData['stock_quantity'],
        $productData['brand'] ?? null,
        $productData['model'] ?? null,
        $productData['sku'] ?? null,
        $productData['tags'] ?? null,
        $productData['shipping_info'] ?? null,
        $productData['return_policy'] ?? null,
        $productId
    ]);

    if ($ok && $oldPrice !== null && $newPrice !== null && $newPrice != $oldPrice) {
        // Store price history
        $hist = $pdo->prepare("INSERT INTO product_price_history (product_id, old_price, new_price) VALUES (?, ?, ?)");
        $hist->execute([$productId, $oldPrice, $newPrice]);

        // If drop >= 10%, notify watchers
        if ($newPrice < $oldPrice && $oldPrice > 0) {
            $dropPct = (($oldPrice - $newPrice) / $oldPrice) * 100.0;
            if ($dropPct >= 10.0) {
                $wq = $pdo->prepare("SELECT user_id FROM product_watchlist WHERE product_id = ?");
                $wq->execute([$productId]);
                foreach ($wq->fetchAll() as $row) {
                    $emailSubject = 'Price Drop - ' . $productTitle;
                    $emailBody = "Hello,\n\n"
                        . "A product you're watching just dropped in price by " . number_format($dropPct, 1) . "%.\n"
                        . "Product: {$productTitle}\n"
                        . "Old price: ₹" . number_format($oldPrice, 2) . "\n"
                        . "New price: ₹" . number_format($newPrice, 2) . "\n\n"
                        . "Log back into ApexGP to grab it before it’s gone!\n";

                    createNotification(
                        $row['user_id'],
                        'system',
                        'Price Dropped',
                        'A product you watch dropped by ' . number_format($dropPct, 1) . '%.',
                        $productId,
                        'product'
                    );
                    sendUserEmail($row['user_id'], $emailSubject, $emailBody);
                }
            }

            // Regardless of threshold, send a single cart message to users with this product
            $cartUsersStmt = $pdo->prepare("SELECT DISTINCT user_id FROM cart WHERE product_id = ?");
            $cartUsersStmt->execute([$productId]);
            $cartUsers = $cartUsersStmt->fetchAll();
            if (!empty($cartUsers)) {
                $subject = 'Price Drop - ' . $productTitle;
                $content = 'Good news! An item in your cart just dropped by ' . number_format(max(0, $dropPct), 1) . "%.\n"
                         . 'Old price: ₹' . number_format($oldPrice, 2) . '  New price: ₹' . number_format($newPrice, 2) . ".\n"
                         . 'It could be the right time to buy.';

                foreach ($cartUsers as $cu) {
                    $receiverId = (int)$cu['user_id'];
                    $existsStmt = $pdo->prepare("
                        SELECT id FROM messages 
                        WHERE receiver_id = ? AND subject = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                        LIMIT 1
                    ");
                    $existsStmt->execute([$receiverId, $subject]);
                    if (!$existsStmt->fetch()) {
                        $msgStmt = $pdo->prepare("
                            INSERT INTO messages (sender_id, receiver_id, subject, content, is_approved, approved_by, approved_at)
                            VALUES (?, ?, ?, ?, TRUE, ?, NOW())
                        ");
                        $senderId = $sellerId ?: $receiverId;
                        $msgStmt->execute([
                            $senderId,
                            $receiverId,
                            $subject,
                            $content,
                            $senderId
                        ]);
                        sendUserEmail($receiverId, $subject, $content);
                    }
                }
            }
        }
    }

    return $ok;
}

function getUserProducts($userId, $status = null) {
    global $pdo;
    $whereClause = "WHERE seller_id = ?";
    $params = [$userId];
    
    if ($status) {
        $whereClause .= " AND status = ?";
        $params[] = $status;
    }
    
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, c.color as category_color
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        $whereClause
        ORDER BY p.created_at DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function searchProducts($query, $categoryId = null, $minPrice = null, $maxPrice = null, $limit = 20, $offset = 0) {
    global $pdo;
    
    $whereClause = "WHERE p.status = 'active'";
    $params = [];
    
    if ($query) {
        $whereClause .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.brand LIKE ? OR p.tags LIKE ?)";
        $searchTerm = "%$query%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    if ($categoryId) {
        $whereClause .= " AND p.category_id = ?";
        $params[] = $categoryId;
    }
    
    if ($minPrice !== null) {
        $whereClause .= " AND p.price >= ?";
        $params[] = $minPrice;
    }
    
    if ($maxPrice !== null) {
        $whereClause .= " AND p.price <= ?";
        $params[] = $maxPrice;
    }
    
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as seller_name, c.name as category_name, c.color as category_color,
               AVG(pr.rating) as average_rating, COUNT(pr.id) as review_count
        FROM products p
        JOIN users u ON p.seller_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_reviews pr ON p.id = pr.product_id AND pr.is_approved = TRUE
        $whereClause
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT " . intval($limit) . " OFFSET " . intval($offset) . "
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ==============================================
// COUPON FUNCTIONS
// ==============================================

function validateCoupon($couponCode, $userId, $orderAmount) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM coupons 
        WHERE code = ? AND is_active = TRUE 
        AND valid_from <= NOW() AND (valid_until IS NULL OR valid_until >= NOW())
        AND (usage_limit IS NULL OR used_count < usage_limit)
        AND min_order_amount <= ?
    ");
    $stmt->execute([$couponCode, $orderAmount]);
    return $stmt->fetch();
}

function applyCoupon($couponId, $orderAmount) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([$couponId]);
    $coupon = $stmt->fetch();

    if (!$coupon) return false;
    
    if ($coupon['type'] === 'percentage') {
        $discount = ($orderAmount * $coupon['value']) / 100;
        if ($coupon['max_discount_amount'] && $discount > $coupon['max_discount_amount']) {
            $discount = $coupon['max_discount_amount'];
        }
    } else {
        $discount = $coupon['value'];
    }
    
    return min($discount, $orderAmount);
}

function getAvailableCouponsForAmount($orderAmount, $limit = 3) {
    global $pdo;
    $limit = (int)$limit;
    if ($limit <= 0) {
        $limit = 3;
    }
    $sql = "
        SELECT * FROM coupons
        WHERE is_active = TRUE
          AND valid_from <= NOW()
          AND (valid_until IS NULL OR valid_until >= NOW())
          AND (usage_limit IS NULL OR used_count < usage_limit)
          AND min_order_amount <= ?
        ORDER BY min_order_amount ASC, id ASC
        LIMIT {$limit}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$orderAmount]);
    return $stmt->fetchAll();
}

function useCoupon($couponId, $userId, $orderId, $discountAmount) {
    global $pdo;
    $pdo->beginTransaction();
    
    try {
        // Update coupon usage count
        $stmt = $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?");
        $stmt->execute([$couponId]);
        
        // Record coupon usage
        $stmt = $pdo->prepare("INSERT INTO user_coupon_usage (user_id, coupon_id, order_id, discount_amount) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $couponId, $orderId, $discountAmount]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollback();
        return false;
    }
}

// ==============================================
// ADDRESS FUNCTIONS
// ==============================================

function addUserAddress($userId, $addressData) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO user_addresses (user_id, type, full_name, phone, address_line_1, address_line_2, city, state, postal_code, country, is_default)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $userId,
        $addressData['type'],
        $addressData['full_name'],
        $addressData['phone'],
        $addressData['address_line_1'],
        $addressData['address_line_2'] ?? '',
        $addressData['city'],
        $addressData['state'],
        $addressData['postal_code'],
        $addressData['country'] ?? 'India',
        $addressData['is_default'] ?? false
    ]);
}

function getUserAddresses($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getDefaultAddress($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? AND is_default = TRUE LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

// ==============================================
// ENHANCED DASHBOARD STATS
// ==============================================

function getEnhancedDashboardStats($userId = null, $role = 'user') {
    global $pdo;
    
    if ($role === 'admin') {
        $stats = getDashboardStats($userId, $role);
        
        // Additional admin stats
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
        $stats['pending_orders'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered'");
        $stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
        
        return $stats;
    } else {
        $stats = getDashboardStats($userId, $role);
        
        // Additional user stats
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['cart_items'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM product_favorites WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['favorites'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$userId]);
        $stats['unread_notifications'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE buyer_id = ?");
        $stmt->execute([$userId]);
        $stats['total_orders'] = $stmt->fetch()['count'];
        
        return $stats;
    }
}
?>
