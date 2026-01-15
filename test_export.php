<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Start session and connect to database
session_start();
$database = new Database();
$db = $database->getConnection();

// Test PDF export
echo "Testing PDF export functionality...\n";
ob_start();
$_GET['export'] = 'pdf';
$_GET['report'] = 'overview';
include 'admin/reports.php';
$output = ob_get_clean();

if (strpos($output, '%PDF-1.4') !== false) {
    echo "✓ PDF export test passed\n";
} else {
    echo "✗ PDF export test failed\n";
}

// Test Excel export
echo "Testing Excel export functionality...\n";
ob_start();
$_GET['export'] = 'excel';
$_GET['report'] = 'overview';
include 'admin/reports.php';
$output = ob_get_clean();

if (strpos($output, '<table') !== false) {
    echo "✓ Excel export test passed\n";
} else {
    echo "✗ Excel export test failed\n";
}

echo "Export functionality test completed!\n";
?>
