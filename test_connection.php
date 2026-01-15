<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        echo "✅ Database connection successful!\n";
        
        // Check if tables exist
        $tables = ['users', 'children', 'vaccines', 'hospitals', 'vaccination_schedule', 'appointments', 'hospital_vaccines'];
        $existing_tables = [];
        
        $stmt = $conn->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $existing_tables[] = $row[0];
        }
        
        echo "📊 Found " . count($existing_tables) . " tables in database.\n";
        
        $missing_tables = array_diff($tables, $existing_tables);
        if (count($missing_tables) > 0) {
            echo "❌ Missing tables: " . implode(', ', $missing_tables) . "\n";
            echo "💡 Run the database.sql file to create missing tables.\n";
        } else {
            echo "✅ All required tables exist!\n";
        }
        
        // Check if admin user exists
        $stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
        $admin_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($admin_count > 0) {
            echo "✅ Admin user exists!\n";
        } else {
            echo "❌ Admin user not found. Run database.sql to insert default data.\n";
        }
        
    } else {
        echo "❌ Database connection failed!\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "💡 Make sure MySQL is running and the database 'vaccination_system' exists.\n";
}
?>
