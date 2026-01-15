<?php
// Test script for profile picture functionality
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

// Check if users table has profile_picture column
echo "Checking if users table has profile_picture column...\n";
try {
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('profile_picture', $columns)) {
        echo "✓ profile_picture column exists in users table\n";
    } else {
        echo "✗ profile_picture column does not exist in users table\n";
        echo "Please run the SQL migration to add the column:\n";
        echo "ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL AFTER address;\n";
    }
} catch (PDOException $e) {
    echo "✗ Error checking users table: " . $e->getMessage() . "\n";
}

// Check uploads directory
echo "Checking uploads directory...\n";
$upload_dir = 'uploads/profile_pictures/';
if (is_dir($upload_dir) && is_writable($upload_dir)) {
    echo "✓ Uploads directory exists and is writable\n";
} else {
    echo "✗ Uploads directory issues:\n";
    if (!is_dir($upload_dir)) {
        echo "  - Directory does not exist\n";
    }
    if (!is_writable($upload_dir)) {
        echo "  - Directory is not writable\n";
    }
}

// Test file upload functionality
echo "\nTesting file upload functionality...\n";
echo "Supported file types: JPEG, PNG, GIF\n";
echo "Maximum file size: 2MB\n";

echo "\nProfile picture URLs:\n";
echo "- Admin: http://localhost/vaccination_system/admin/profile.php\n";
echo "- Parent: http://localhost/vaccination_system/parent/profile.php\n";
echo "- Hospital: http://localhost/vaccination_system/hospital/profile.php\n";

echo "\nTo test:\n";
echo "1. Login to any user account\n";
echo "2. Navigate to the profile page\n";
echo "3. Click 'Change Photo' button\n";
echo "4. Select an image file (JPEG, PNG, or GIF under 2MB)\n";
echo "5. The image should upload and display automatically\n";
echo "6. Use 'Remove' button to delete the profile picture\n";
?>
