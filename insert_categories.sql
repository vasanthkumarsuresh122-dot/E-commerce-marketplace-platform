-- Insert Categories for ApexGP Marketplace
-- Run this if categories are missing

USE apexgp_marketplace;

-- First, create the categories table if it doesn't exist
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    color VARCHAR(7) DEFAULT '#007bff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample categories only if they don't exist
INSERT IGNORE INTO categories (id, name, description, icon, color) VALUES
(1, 'Electronics', 'Electronic devices and gadgets', 'fas fa-laptop', '#007bff'),
(2, 'Fashion', 'Clothing and accessories', 'fas fa-tshirt', '#e83e8c'),
(3, 'Home & Garden', 'Home improvement and garden items', 'fas fa-home', '#28a745'),
(4, 'Sports', 'Sports equipment and gear', 'fas fa-futbol', '#ffc107'),
(5, 'Books', 'Books and educational materials', 'fas fa-book', '#6f42c1'),
(6, 'Automotive', 'Car parts and accessories', 'fas fa-car', '#dc3545');

-- Update existing categories if they exist
UPDATE categories SET 
    name = 'Electronics', 
    description = 'Electronic devices and gadgets', 
    icon = 'fas fa-laptop', 
    color = '#007bff' 
WHERE id = 1;

UPDATE categories SET 
    name = 'Fashion', 
    description = 'Clothing and accessories', 
    icon = 'fas fa-tshirt', 
    color = '#e83e8c' 
WHERE id = 2;

UPDATE categories SET 
    name = 'Home & Garden', 
    description = 'Home improvement and garden items', 
    icon = 'fas fa-home', 
    color = '#28a745' 
WHERE id = 3;

UPDATE categories SET 
    name = 'Sports', 
    description = 'Sports equipment and gear', 
    icon = 'fas fa-futbol', 
    color = '#ffc107' 
WHERE id = 4;

UPDATE categories SET 
    name = 'Books', 
    description = 'Books and educational materials', 
    icon = 'fas fa-book', 
    color = '#6f42c1' 
WHERE id = 5;

UPDATE categories SET 
    name = 'Automotive', 
    description = 'Car parts and accessories', 
    icon = 'fas fa-car', 
    color = '#dc3545' 
WHERE id = 6;

-- Verify categories were inserted
SELECT * FROM categories;
