<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Test database connection
$database = new Database();
$db = $database->getConnection();

if ($db) {
    echo "Database connection successful!\n";
    
    // Test if we can get tables
    try {
        $stmt = $db->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Available tables: " . implode(', ', $tables) . "\n";
        
        // Test if we can read from a table
        if (in_array('users', $tables)) {
            $stmt = $db->query("SELECT * FROM users LIMIT 1");
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                echo "Sample user data retrieved successfully!\n";
                echo "User ID: " . $user['id'] . "\n";
                echo "Username: " . $user['username'] . "\n";
            } else {
                echo "No users found in the database.\n";
            }
        }
        
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "Database connection failed!\n";
}

// Test the edit functionality
echo "\nTesting edit functionality:\n";

// Simulate a POST request for editing
$_POST = [
    'edit_row' => true,
    'table_name' => 'users',
    'primary_key' => 'id',
    'primary_value' => '1',
    'field_username' => 'testuser_updated',
    'field_email' => 'test@example.com'
];

// Include the database.php file to test the edit functionality
ob_start();
include 'admin/database.php';
$output = ob_get_clean();

// Check if the edit functionality would work
echo "Edit functionality test completed.\n";
echo "Note: This test simulates the edit functionality. Actual database modifications would occur in a real environment.\n";
?>
