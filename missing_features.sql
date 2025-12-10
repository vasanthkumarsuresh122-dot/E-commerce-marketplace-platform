-- Missing Features for ApexGP Marketplace
-- Run this after importing the main schema.sql

USE apexgp_marketplace;

-- ==============================================
-- CART FUNCTIONALITY
-- ==============================================

-- Shopping cart table
CREATE TABLE IF NOT EXISTS cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- ==============================================
-- PAYMENT & TRANSACTION SYSTEM
-- ==============================================

-- Payment methods table
CREATE TABLE IF NOT EXISTS payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    method_type ENUM('credit_card', 'debit_card', 'paypal', 'bank_transfer', 'cash_on_delivery') NOT NULL,
    card_number VARCHAR(20), -- Last 4 digits only for security
    card_holder_name VARCHAR(100),
    expiry_date VARCHAR(7), -- MM/YYYY format
    is_default BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Transactions table (for payment tracking)
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    payment_method_id INT,
    transaction_id VARCHAR(100) UNIQUE, -- External payment gateway transaction ID
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'INR',
    status ENUM('pending', 'processing', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_gateway VARCHAR(50), -- 'stripe', 'paypal', 'razorpay', etc.
    gateway_response JSON, -- Store gateway response data
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id) ON DELETE SET NULL
);

-- ==============================================
-- ENHANCED ORDERS TABLE
-- ==============================================

-- Add missing columns to existing orders table
ALTER TABLE orders 
ADD COLUMN IF NOT EXISTS quantity INT DEFAULT 1,
ADD COLUMN IF NOT EXISTS shipping_address TEXT,
ADD COLUMN IF NOT EXISTS billing_address TEXT,
ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS shipping_cost DECIMAL(10,2) DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS tax_amount DECIMAL(10,2) DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS notes TEXT,
ADD COLUMN IF NOT EXISTS tracking_number VARCHAR(100),
ADD COLUMN IF NOT EXISTS estimated_delivery DATE;

-- ==============================================
-- PRODUCT VIEWS & ANALYTICS
-- ==============================================

-- Product views tracking
CREATE TABLE IF NOT EXISTS product_views (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT, -- NULL for anonymous users
    ip_address VARCHAR(45),
    user_agent TEXT,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Product favorites/wishlist
CREATE TABLE IF NOT EXISTS product_favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_favorite (user_id, product_id)
);

-- ==============================================
-- ENHANCED PRODUCT MANAGEMENT
-- ==============================================

-- Add missing columns to products table
ALTER TABLE products 
ADD COLUMN IF NOT EXISTS stock_quantity INT DEFAULT 1,
ADD COLUMN IF NOT EXISTS min_order_quantity INT DEFAULT 1,
ADD COLUMN IF NOT EXISTS max_order_quantity INT DEFAULT 10,
ADD COLUMN IF NOT EXISTS weight DECIMAL(8,2), -- in kg
ADD COLUMN IF NOT EXISTS dimensions VARCHAR(50), -- LxWxH in cm
ADD COLUMN IF NOT EXISTS brand VARCHAR(100),
ADD COLUMN IF NOT EXISTS model VARCHAR(100),
ADD COLUMN IF NOT EXISTS sku VARCHAR(100),
ADD COLUMN IF NOT EXISTS tags TEXT, -- JSON array of tags
ADD COLUMN IF NOT EXISTS view_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS favorite_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS is_featured BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS shipping_info TEXT,
ADD COLUMN IF NOT EXISTS return_policy TEXT,
ADD COLUMN IF NOT EXISTS offline_checker_id INT NULL,
ADD COLUMN IF NOT EXISTS offline_checked BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS offline_checked_at TIMESTAMP NULL,
ADD COLUMN IF NOT EXISTS offline_check_notes TEXT,
ADD COLUMN IF NOT EXISTS offline_check_rewarded BOOLEAN DEFAULT FALSE,
ADD CONSTRAINT IF NOT EXISTS fk_products_offline_checker
    FOREIGN KEY (offline_checker_id) REFERENCES users(id) ON DELETE SET NULL;

-- ==============================================
-- REVIEWS & RATINGS SYSTEM
-- ==============================================

-- Product reviews table
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT, -- Link to the order that generated this review
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(200),
    review_text TEXT,
    is_verified_purchase BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_product_review (user_id, product_id)
);

-- Review helpfulness tracking
CREATE TABLE IF NOT EXISTS review_helpfulness (
    id INT PRIMARY KEY AUTO_INCREMENT,
    review_id INT NOT NULL,
    user_id INT NOT NULL,
    is_helpful BOOLEAN NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES product_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_review_helpfulness (user_id, review_id)
);

-- ==============================================
-- NOTIFICATIONS SYSTEM
-- ==============================================

-- User notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type ENUM('order_update', 'message', 'product_approved', 'product_rejected', 'payment_received', 'review_received', 'system') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT, -- ID of related order, product, message, etc.
    related_type VARCHAR(50), -- 'order', 'product', 'message', etc.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ==============================================
-- COUPONS & DISCOUNTS
-- ==============================================

-- Coupons table
CREATE TABLE IF NOT EXISTS coupons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    type ENUM('percentage', 'fixed_amount') NOT NULL,
    value DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) DEFAULT 0.00,
    max_discount_amount DECIMAL(10,2),
    usage_limit INT,
    used_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    valid_from TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    valid_until TIMESTAMP NULL,
    created_by INT, -- Admin who created the coupon
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- User coupon usage tracking
CREATE TABLE IF NOT EXISTS user_coupon_usage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    coupon_id INT NOT NULL,
    order_id INT NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ==============================================
-- SHIPPING & ADDRESSES
-- ==============================================

-- User addresses table
CREATE TABLE IF NOT EXISTS user_addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type ENUM('home', 'work', 'other') DEFAULT 'home',
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address_line_1 VARCHAR(200) NOT NULL,
    address_line_2 VARCHAR(200),
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ==============================================
-- INDEXES FOR PERFORMANCE
-- ==============================================

-- Add indexes for better performance
CREATE INDEX IF NOT EXISTS idx_products_status ON products(status);
CREATE INDEX IF NOT EXISTS idx_products_seller ON products(seller_id);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);
CREATE INDEX IF NOT EXISTS idx_orders_buyer ON orders(buyer_id);
CREATE INDEX IF NOT EXISTS idx_orders_seller ON orders(seller_id);
CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status);
CREATE INDEX IF NOT EXISTS idx_cart_user ON cart(user_id);
CREATE INDEX IF NOT EXISTS idx_transactions_order ON transactions(order_id);
CREATE INDEX IF NOT EXISTS idx_product_views_product ON product_views(product_id);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_read ON notifications(is_read);

-- ==============================================
-- SAMPLE DATA FOR TESTING
-- ==============================================

-- Insert sample coupons
INSERT IGNORE INTO coupons (code, name, description, type, value, min_order_amount, usage_limit, valid_until) VALUES
('WELCOME10', 'Welcome Discount', '10% off on your first order', 'percentage', 10.00, 500.00, 100, DATE_ADD(NOW(), INTERVAL 1 YEAR)),
('SAVE50', 'Flat 50 Off', 'Get ₹50 off on orders above ₹1000', 'fixed_amount', 50.00, 1000.00, 50, DATE_ADD(NOW(), INTERVAL 6 MONTH)),
('SUMMER20', 'Summer Sale', '20% off on all electronics', 'percentage', 20.00, 2000.00, 200, DATE_ADD(NOW(), INTERVAL 3 MONTH));

-- Insert sample payment methods for admin user
INSERT IGNORE INTO payment_methods (user_id, method_type, card_number, card_holder_name, expiry_date, is_default) VALUES
(1, 'credit_card', '****1234', 'Admin User', '12/2025', TRUE);

-- ==============================================
-- VIEWS FOR COMMON QUERIES
-- ==============================================

-- View for user dashboard stats
CREATE OR REPLACE VIEW user_dashboard_stats AS
SELECT 
    u.id as user_id,
    u.username,
    u.points,
    u.level,
    COUNT(DISTINCT p.id) as total_products,
    COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) as active_products,
    COUNT(DISTINCT o.id) as total_orders,
    COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) as completed_orders,
    COUNT(DISTINCT c.id) as cart_items,
    COUNT(DISTINCT f.id) as favorites_count
FROM users u
LEFT JOIN products p ON u.id = p.seller_id
LEFT JOIN orders o ON u.id = o.buyer_id
LEFT JOIN cart c ON u.id = c.user_id
LEFT JOIN product_favorites f ON u.id = f.user_id
GROUP BY u.id, u.username, u.points, u.level;

-- View for product details with seller info
CREATE OR REPLACE VIEW product_details_view AS
SELECT 
    p.*,
    u.username as seller_name,
    u.email as seller_email,
    u.points as seller_points,
    u.level as seller_level,
    c.name as category_name,
    c.color as category_color,
    c.icon as category_icon,
    AVG(pr.rating) as average_rating,
    COUNT(pr.id) as review_count,
    COUNT(pv.id) as total_views
FROM products p
JOIN users u ON p.seller_id = u.id
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN product_reviews pr ON p.id = pr.product_id AND pr.is_approved = TRUE
LEFT JOIN product_views pv ON p.id = pv.product_id
GROUP BY p.id;

-- ==============================================
-- STORED PROCEDURES
-- ==============================================

-- ==============================================
-- PRICE WATCH & HISTORY (NEW)
-- ==============================================

-- Track product price changes over time
CREATE TABLE IF NOT EXISTS product_price_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    old_price DECIMAL(10,2) NOT NULL,
    new_price DECIMAL(10,2) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Users can watch products for price changes
CREATE TABLE IF NOT EXISTS product_watchlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_product_watch (user_id, product_id)
);

-- Procedure to add product to cart
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS AddToCart(
    IN p_user_id INT,
    IN p_product_id INT,
    IN p_quantity INT
)
BEGIN
    DECLARE product_exists INT DEFAULT 0;
    DECLARE current_quantity INT DEFAULT 0;
    
    -- Check if product exists and is active
    SELECT COUNT(*) INTO product_exists 
    FROM products 
    WHERE id = p_product_id AND status = 'active';
    
    IF product_exists > 0 THEN
        -- Check if item already exists in cart
        SELECT quantity INTO current_quantity 
        FROM cart 
        WHERE user_id = p_user_id AND product_id = p_product_id;
        
        IF current_quantity > 0 THEN
            -- Update existing cart item
            UPDATE cart 
            SET quantity = current_quantity + p_quantity,
                updated_at = CURRENT_TIMESTAMP
            WHERE user_id = p_user_id AND product_id = p_product_id;
        ELSE
            -- Add new item to cart
            INSERT INTO cart (user_id, product_id, quantity)
            VALUES (p_user_id, p_product_id, p_quantity);
        END IF;
        
        SELECT 'SUCCESS' as status, 'Product added to cart' as message;
    ELSE
        SELECT 'ERROR' as status, 'Product not found or not available' as message;
    END IF;
END //
DELIMITER ;

-- Procedure to create order from cart
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS CreateOrderFromCart(
    IN p_user_id INT,
    IN p_shipping_address TEXT,
    IN p_billing_address TEXT,
    IN p_payment_method_id INT
)
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE cart_product_id INT;
    DECLARE cart_quantity INT;
    DECLARE product_price DECIMAL(10,2);
    DECLARE seller_id INT;
    DECLARE total_amount DECIMAL(10,2) DEFAULT 0;
    DECLARE order_id INT;
    
    DECLARE cart_cursor CURSOR FOR
        SELECT c.product_id, c.quantity, p.price, p.seller_id
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = p_user_id AND p.status = 'active';
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    START TRANSACTION;
    
    -- Create main order record
    INSERT INTO orders (buyer_id, seller_id, product_id, quantity, total_amount, shipping_address, billing_address, payment_status)
    VALUES (p_user_id, 0, 0, 0, 0, p_shipping_address, p_billing_address, 'pending');
    
    SET order_id = LAST_INSERT_ID();
    
    -- Process each cart item
    OPEN cart_cursor;
    cart_loop: LOOP
        FETCH cart_cursor INTO cart_product_id, cart_quantity, product_price, seller_id;
        IF done THEN
            LEAVE cart_loop;
        END IF;
        
        -- Create individual order for each product
        INSERT INTO orders (buyer_id, seller_id, product_id, quantity, total_amount, shipping_address, billing_address, payment_status)
        VALUES (p_user_id, seller_id, cart_product_id, cart_quantity, product_price * cart_quantity, p_shipping_address, p_billing_address, 'pending');
        
        SET total_amount = total_amount + (product_price * cart_quantity);
        
        -- Update product stock
        UPDATE products 
        SET stock_quantity = stock_quantity - cart_quantity
        WHERE id = cart_product_id;
        
    END LOOP;
    CLOSE cart_cursor;
    
    -- Update main order with total amount
    UPDATE orders 
    SET total_amount = total_amount
    WHERE id = order_id;
    
    -- Clear user's cart
    DELETE FROM cart WHERE user_id = p_user_id;
    
    COMMIT;
    
    SELECT order_id as new_order_id, total_amount;
END //
DELIMITER ;

-- ==============================================
-- TRIGGERS
-- ==============================================

-- Trigger to update product view count
DELIMITER //
CREATE TRIGGER IF NOT EXISTS update_product_view_count
AFTER INSERT ON product_views
FOR EACH ROW
BEGIN
    UPDATE products 
    SET view_count = view_count + 1 
    WHERE id = NEW.product_id;
END //
DELIMITER ;

-- Trigger to update product favorite count
DELIMITER //
CREATE TRIGGER IF NOT EXISTS update_product_favorite_count_insert
AFTER INSERT ON product_favorites
FOR EACH ROW
BEGIN
    UPDATE products 
    SET favorite_count = favorite_count + 1 
    WHERE id = NEW.product_id;
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER IF NOT EXISTS update_product_favorite_count_delete
AFTER DELETE ON product_favorites
FOR EACH ROW
BEGIN
    UPDATE products 
    SET favorite_count = favorite_count - 1 
    WHERE id = OLD.product_id;
END //
DELIMITER ;

-- ==============================================
-- COMPLETION MESSAGE
-- ==============================================

SELECT 'Database enhancement completed successfully!' as status,
       'Added cart, payment, reviews, notifications, and other missing features' as message;
