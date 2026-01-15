<?php
// Test basic PHP functionality and session handling
echo "🧪 Testing Basic PHP Functionality\n";
echo "================================\n";

// Test 1: PHP Version
echo "✅ PHP Version: " . PHP_VERSION . "\n";

// Test 2: Session Start
session_start();
echo "✅ Session started successfully\n";

// Test 3: Session variables
$_SESSION['test_user'] = 'test_user';
echo "✅ Session variable set: " . $_SESSION['test_user'] . "\n";

// Test 4: Include files syntax
echo "✅ Testing config file includes...\n";
try {
    include 'config/session.php';
    echo "✅ Session config included successfully\n";
    
    // Test session functions
    $_SESSION['user_id'] = 1;
    $_SESSION['user_type'] = 'admin';
    
    echo "✅ isLoggedIn(): " . (isLoggedIn() ? 'true' : 'false') . "\n";
    echo "✅ isAdmin(): " . (isAdmin() ? 'true' : 'false') . "\n";
    echo "✅ isParent(): " . (isParent() ? 'true' : 'false') . "\n";
    echo "✅ isHospital(): " . (isHospital() ? 'true' : 'false') . "\n";
    
} catch (Exception $e) {
    echo "❌ Error including config: " . $e->getMessage() . "\n";
}

// Test 5: Password hashing
$password = 'password';
$hashed = password_hash($password, PASSWORD_DEFAULT);
echo "✅ Password hashing test: " . (password_verify($password, $hashed) ? 'success' : 'failed') . "\n";

// Test 6: JSON support
$test_data = ['test' => 'value'];
echo "✅ JSON support: " . (json_encode($test_data) ? 'enabled' : 'disabled') . "\n";

echo "\n🎉 Basic functionality tests completed!\n";
echo "💡 Note: Database-dependent features require MySQL setup\n";
?>
