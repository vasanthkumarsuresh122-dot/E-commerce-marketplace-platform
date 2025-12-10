<?php
// Fix Categories for ApexGP Marketplace
// Run this to ensure categories are properly inserted

require_once 'config/database.php';

try {
    echo "Fixing categories for ApexGP Marketplace...\n\n";
    
    // First, create the categories table if it doesn't exist
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        icon VARCHAR(50),
        color VARCHAR(7) DEFAULT '#007bff',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($createTableSQL);
    echo "✅ Categories table created/verified\n";
    
    // Insert or update categories (avoiding foreign key constraint issues)
    $categories = [
        [1, 'Electronics', 'Electronic devices and gadgets', 'fas fa-laptop', '#007bff'],
        [2, 'Fashion', 'Clothing and accessories', 'fas fa-tshirt', '#e83e8c'],
        [3, 'Home & Garden', 'Home improvement and garden items', 'fas fa-home', '#28a745'],
        [4, 'Sports', 'Sports equipment and gear', 'fas fa-futbol', '#ffc107'],
        [5, 'Books', 'Books and educational materials', 'fas fa-book', '#6f42c1'],
        [6, 'Automotive', 'Car parts and accessories', 'fas fa-car', '#dc3545']
    ];
    
    // First, try to insert with IGNORE to avoid duplicates
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (id, name, description, icon, color) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($categories as $category) {
        $stmt->execute($category);
        echo "✅ Added/Updated category: {$category[1]}\n";
    }
    
    // Then update existing categories to ensure they have correct data
    $updateStmt = $pdo->prepare("UPDATE categories SET name = ?, description = ?, icon = ?, color = ? WHERE id = ?");
    
    foreach ($categories as $category) {
        $updateStmt->execute([$category[1], $category[2], $category[3], $category[4], $category[0]]);
    }
    
    // Verify categories were inserted
    $stmt = $pdo->query("SELECT * FROM categories");
    $result = $stmt->fetchAll();
    
    echo "\n📋 Categories in database:\n";
    foreach ($result as $category) {
        echo "- ID: {$category['id']}, Name: {$category['name']}, Icon: {$category['icon']}\n";
    }
    
    echo "\n🎉 Categories fixed successfully!\n";
    echo "🌐 Now visit: http://localhost/apexGP to see the categories working!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
