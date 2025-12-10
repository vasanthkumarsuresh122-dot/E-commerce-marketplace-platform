<?php
// Setup Sample Data for ApexGP Marketplace
// Run this file once to populate the database with sample products

require_once 'config/database.php';

try {
    echo "Setting up sample data for ApexGP Marketplace...\n\n";
    
    // Read and execute the sample products SQL file
    $sqlFile = 'database/sample_products.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("Sample products SQL file not found!");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                $successCount++;
            } catch (PDOException $e) {
                $errorCount++;
                echo "Error executing statement: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "Sample data setup completed!\n";
    echo "Successful statements: $successCount\n";
    echo "Errors: $errorCount\n\n";
    
    if ($errorCount == 0) {
        echo "✅ Sample data has been successfully added to the database!\n";
        echo "📱 You can now see products on the home page\n";
        echo "🛒 Browse categories and search for products\n";
        echo "👥 Sample users have been created with products\n\n";
        
        echo "Sample Users Created:\n";
        echo "- john@example.com (password: password)\n";
        echo "- jane@example.com (password: password)\n";
        echo "- mike@example.com (password: password)\n";
        echo "- sarah@example.com (password: password)\n\n";
        
        echo "🌐 Visit: http://localhost/apexGP to see the marketplace!\n";
    } else {
        echo "❌ Some errors occurred. Please check the database connection and try again.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
