-- Sample Products for ApexGP Marketplace
-- Run this after importing the main schema.sql

USE apexgp_marketplace;

-- Insert sample products (assuming we have users with IDs 1, 2, 3, etc.)
-- First, let's add some sample users if they don't exist
INSERT IGNORE INTO users (id, username, email, password, first_name, last_name, role, points, is_verified) VALUES
(2, 'john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', 'user', 250, TRUE),
(3, 'jane_smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', 'user', 180, TRUE),
(4, 'mike_wilson', 'mike@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike', 'Wilson', 'user', 320, TRUE),
(5, 'sarah_jones', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Jones', 'user', 150, TRUE);

-- Insert sample products
INSERT INTO products (title, description, price, category_id, seller_id, product_type, condition_rating, images, quality_verified, verification_score, status) VALUES

-- Electronics
('iPhone 14 Pro Max', 'Latest iPhone with A16 Bionic chip, 48MP camera, and ProMotion display. Perfect condition, used for 3 months only.', 89999.00, 1, 2, 'used', 5, '[]', TRUE, 0.95, 'active'),
('Samsung Galaxy S23 Ultra', 'Premium Android smartphone with S Pen, 200MP camera, and 5000mAh battery. Like new condition.', 109999.00, 1, 3, 'new', 5, '[]', TRUE, 0.98, 'active'),
('MacBook Pro M2', '13-inch MacBook Pro with M2 chip, 8GB RAM, 256GB SSD. Excellent condition, barely used.', 129999.00, 1, 4, 'used', 4, '[]', TRUE, 0.92, 'active'),
('Dell XPS 13', 'Ultrabook with Intel i7, 16GB RAM, 512GB SSD. Great for professionals and students.', 89999.00, 1, 5, 'new', 5, '[]', TRUE, 0.96, 'active'),
('Sony WH-1000XM4', 'Premium noise-cancelling headphones with 30-hour battery life. Perfect for music lovers.', 24999.00, 1, 2, 'used', 4, '[]', TRUE, 0.89, 'active'),
('iPad Air 5th Gen', '10.9-inch iPad with M1 chip, 64GB storage. Perfect for work and entertainment.', 49999.00, 1, 3, 'new', 5, '[]', TRUE, 0.94, 'active'),

-- Fashion
('Nike Air Max 270', 'Comfortable running shoes with Air Max technology. Size 10, worn only a few times.', 8999.00, 2, 4, 'used', 4, '[]', TRUE, 0.87, 'active'),
('Adidas Ultraboost 22', 'Premium running shoes with Boost technology. Size 9, excellent condition.', 12999.00, 2, 5, 'new', 5, '[]', TRUE, 0.93, 'active'),
('Levi\'s 501 Jeans', 'Classic straight-fit jeans, size 32x34. Vintage style, good condition.', 2999.00, 2, 2, 'used', 3, '[]', TRUE, 0.85, 'active'),
('Zara Blazer', 'Professional blazer for office wear, size M. Navy blue color, excellent condition.', 4999.00, 2, 3, 'used', 4, '[]', TRUE, 0.91, 'active'),

-- Home & Garden
('IKEA Dining Table', 'Modern wooden dining table, seats 6 people. Perfect for family dinners.', 15999.00, 3, 4, 'used', 4, '[]', TRUE, 0.88, 'active'),
('Philips Air Fryer', 'Healthy cooking with 4.2L capacity. Used for 6 months, excellent condition.', 8999.00, 3, 5, 'used', 4, '[]', TRUE, 0.90, 'active'),
('Dyson V11 Vacuum', 'Cordless vacuum cleaner with powerful suction. Great for home cleaning.', 29999.00, 3, 2, 'new', 5, '[]', TRUE, 0.95, 'active'),
('Kitchen Knife Set', 'Professional 6-piece knife set with wooden block. Perfect for cooking enthusiasts.', 3999.00, 3, 3, 'new', 5, '[]', TRUE, 0.92, 'active'),

-- Sports
('Wilson Tennis Racket', 'Professional tennis racket, used by intermediate players. Good condition.', 4999.00, 4, 4, 'used', 3, '[]', TRUE, 0.86, 'active'),
('Nike Basketball', 'Official size basketball, perfect for outdoor games. Barely used.', 1999.00, 4, 5, 'used', 4, '[]', TRUE, 0.89, 'active'),
('Yoga Mat Premium', 'Non-slip yoga mat with carrying strap. Perfect for home workouts.', 2499.00, 4, 2, 'new', 5, '[]', TRUE, 0.94, 'active'),
('Cycling Helmet', 'Safety helmet for cycling, adjustable size. Excellent condition.', 1999.00, 4, 3, 'used', 4, '[]', TRUE, 0.87, 'active'),

-- Books
('Clean Code by Robert Martin', 'Programming book for software developers. Essential reading for coders.', 999.00, 5, 4, 'used', 4, '[]', TRUE, 0.93, 'active'),
('The Lean Startup', 'Business book about startup methodology. Great for entrepreneurs.', 1299.00, 5, 5, 'new', 5, '[]', TRUE, 0.96, 'active'),
('Design Patterns', 'Gang of Four design patterns book. Classic programming reference.', 1499.00, 5, 2, 'used', 3, '[]', TRUE, 0.88, 'active'),
('Atomic Habits', 'Self-improvement book by James Clear. Life-changing read.', 899.00, 5, 3, 'new', 5, '[]', TRUE, 0.91, 'active'),

-- Automotive
('Car Phone Mount', 'Magnetic phone mount for car dashboard. Universal compatibility.', 999.00, 6, 4, 'new', 5, '[]', TRUE, 0.94, 'active'),
('Car Air Freshener', 'Premium car air freshener, lavender scent. Long-lasting fragrance.', 299.00, 6, 5, 'new', 5, '[]', TRUE, 0.89, 'active'),
('Car Charger USB', 'Dual USB car charger with fast charging. Compatible with all devices.', 799.00, 6, 2, 'used', 4, '[]', TRUE, 0.92, 'active'),
('Car Seat Covers', 'Premium leather car seat covers, universal fit. Excellent condition.', 3999.00, 6, 3, 'used', 4, '[]', TRUE, 0.87, 'active');

-- Insert quality verifications for the products
INSERT INTO quality_verifications (product_id, ai_score, human_verified, verified_by, verification_notes) VALUES
(1, 0.95, TRUE, 1, 'Product verified as authentic iPhone. All features working properly.'),
(2, 0.98, TRUE, 1, 'Genuine Samsung Galaxy S23 Ultra. Sealed box, brand new condition.'),
(3, 0.92, TRUE, 1, 'Authentic MacBook Pro M2. Minor scratches on body, otherwise excellent.'),
(4, 0.96, TRUE, 1, 'Original Dell XPS 13. All components verified and working.'),
(5, 0.89, TRUE, 1, 'Genuine Sony headphones. Sound quality excellent, minor wear on ear pads.'),
(6, 0.94, TRUE, 1, 'Authentic iPad Air. Screen perfect, all functions working.'),
(7, 0.87, TRUE, 1, 'Original Nike shoes. Slight wear on sole, otherwise good condition.'),
(8, 0.93, TRUE, 1, 'Genuine Adidas Ultraboost. Brand new, authentic product.'),
(9, 0.85, TRUE, 1, 'Original Levi\'s jeans. Vintage style, authentic denim.'),
(10, 0.91, TRUE, 1, 'Genuine Zara blazer. Professional quality, excellent condition.'),
(11, 0.88, TRUE, 1, 'Original IKEA table. Solid construction, minor scratches.'),
(12, 0.90, TRUE, 1, 'Genuine Philips air fryer. All functions working perfectly.'),
(13, 0.95, TRUE, 1, 'Original Dyson vacuum. Powerful suction, excellent condition.'),
(14, 0.92, TRUE, 1, 'Professional knife set. Sharp blades, authentic brand.'),
(15, 0.86, TRUE, 1, 'Original Wilson racket. Good condition for intermediate players.'),
(16, 0.89, TRUE, 1, 'Genuine Nike basketball. Proper weight and bounce.'),
(17, 0.94, TRUE, 1, 'Premium yoga mat. Non-slip surface, excellent quality.'),
(18, 0.87, TRUE, 1, 'Safety certified helmet. Proper fit and protection.'),
(19, 0.93, TRUE, 1, 'Original programming book. Clean pages, authentic content.'),
(20, 0.96, TRUE, 1, 'Genuine business book. New condition, authentic publisher.'),
(21, 0.88, TRUE, 1, 'Original design patterns book. Classic reference material.'),
(22, 0.91, TRUE, 1, 'Authentic self-help book. Clean condition, genuine content.'),
(23, 0.94, TRUE, 1, 'Original car mount. Strong magnetic hold, universal fit.'),
(24, 0.89, TRUE, 1, 'Genuine air freshener. Long-lasting fragrance.'),
(25, 0.92, TRUE, 1, 'Original car charger. Fast charging capability verified.'),
(26, 0.87, TRUE, 1, 'Premium seat covers. Good fit, authentic leather.');

-- Award some badges to users
INSERT INTO user_badges (user_id, badge_name, badge_icon) VALUES
(2, 'First Seller', 'fas fa-store'),
(2, 'Quality Seller', 'fas fa-star'),
(3, 'Top Seller', 'fas fa-trophy'),
(3, 'Verified Seller', 'fas fa-check-circle'),
(4, 'Active Seller', 'fas fa-fire'),
(4, 'Trusted Seller', 'fas fa-shield-alt'),
(5, 'New Seller', 'fas fa-seedling'),
(5, 'Quality Seller', 'fas fa-star');

-- Add some user activities
INSERT INTO user_activities (user_id, activity_type, points_earned, description) VALUES
(2, 'product_added', 20, 'Added iPhone 14 Pro Max'),
(2, 'product_verified', 50, 'iPhone 14 Pro Max verified'),
(2, 'product_added', 20, 'Added Nike Air Max 270'),
(2, 'product_verified', 50, 'Nike Air Max 270 verified'),
(3, 'product_added', 20, 'Added Samsung Galaxy S23 Ultra'),
(3, 'product_verified', 50, 'Samsung Galaxy S23 Ultra verified'),
(3, 'product_added', 20, 'Added Adidas Ultraboost 22'),
(3, 'product_verified', 50, 'Adidas Ultraboost 22 verified'),
(4, 'product_added', 20, 'Added MacBook Pro M2'),
(4, 'product_verified', 50, 'MacBook Pro M2 verified'),
(4, 'product_added', 20, 'Added IKEA Dining Table'),
(4, 'product_verified', 50, 'IKEA Dining Table verified'),
(5, 'product_added', 20, 'Added Dell XPS 13'),
(5, 'product_verified', 50, 'Dell XPS 13 verified'),
(5, 'product_added', 20, 'Added Philips Air Fryer'),
(5, 'product_verified', 50, 'Philips Air Fryer verified');
