<?php
// Test script for database admin functionality
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Test database connection
echo "Testing database connection...\n";
if ($db) {
    echo "✓ Database connection successful\n";
} else {
    echo "✗ Database connection failed\n";
    exit;
}

// Test if database management page is accessible
echo "Testing database management page accessibility...\n";
$database_page = 'admin/database.php';
if (file_exists($database_page)) {
    echo "✓ Database management page exists\n";
    
    // Check if the page contains expected functionality
    $content = file_get_contents($database_page);
    if (strpos($content, 'Database Management') !== false) {
        echo "✓ Database management page has correct title\n";
    }
    if (strpos($content, 'SHOW TABLES') !== false) {
        echo "✓ Database management includes table listing functionality\n";
    }
    if (strpos($content, 'backup') !== false) {
        echo "✓ Database management includes backup functionality\n";
    }
    if (strpos($content, 'SQL Query') !== false) {
        echo "✓ Database management includes SQL query functionality\n";
    }
} else {
    echo "✗ Database management page not found\n";
}

// Test database backup directory
echo "Testing backup directory...\n";
$backup_dir = 'backups/';
if (!is_dir($backup_dir)) {
    echo "⚠ Backup directory doesn't exist, it will be created when needed\n";
} else {
    echo "✓ Backup directory exists\n";
    if (is_writable($backup_dir)) {
        echo "✓ Backup directory is writable\n";
    } else {
        echo "✗ Backup directory is not writable\n";
    }
}

// Test database tables access
echo "Testing database tables access...\n";
try {
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✓ Successfully retrieved " . count($tables) . " tables from database\n";
    
    // Check if essential tables exist
    $essential_tables = ['users', 'children', 'hospitals', 'vaccines', 'appointments'];
    $missing_tables = array_diff($essential_tables, $tables);
    
    if (empty($missing_tables)) {
        echo "✓ All essential tables exist\n";
    } else {
        echo "⚠ Missing tables: " . implode(', ', $missing_tables) . "\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Error accessing database tables: " . $e->getMessage() . "\n";
}

echo "\nDatabase Management Features:\n";
echo "1. Table browsing and structure viewing\n";
echo "2. Database backup creation\n"; 
echo "3. SQL query execution\n";
echo "4. Data export capabilities\n";

echo "\nAccess the database management panel at:\n";
echo "http://localhost/vaccination_system/admin/database.php\n";

echo "\nTo test:\n";
echo "1. Login as admin user\n";
echo "2. Navigate to Database Management from sidebar\n";
echo "3. Browse tables and view data\n";
echo "4. Create a database backup\n";
echo "5. Test SQL queries\n";
?>
