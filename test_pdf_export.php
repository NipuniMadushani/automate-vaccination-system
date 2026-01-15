<?php
// Simple test script to verify PDF export functionality
echo "<h1>PDF Export Test</h1>";

// Test the admin reports PDF export
echo "<h2>Testing Admin Reports PDF Export</h2>";
echo "<p><a href='admin/reports.php?export=pdf&report=overview' target='_blank'>Test Overview PDF Export</a></p>";
echo "<p><a href='admin/reports.php?export=pdf&report=vaccinations' target='_blank'>Test Vaccinations PDF Export</a></p>";
echo "<p><a href='admin/reports.php?export=pdf&report=hospitals' target='_blank'>Test Hospitals PDF Export</a></p>";

// Test the parent reports PDF export
echo "<h2>Testing Parent Reports PDF Export</h2>";
echo "<p><a href='parent/reports.php?export=pdf' target='_blank'>Test Parent PDF Export</a></p>";

// Test Excel exports too
echo "<h2>Testing Excel Exports</h2>";
echo "<p><a href='admin/reports.php?export=excel&report=overview' target='_blank'>Test Overview Excel Export</a></p>";
echo "<p><a href='parent/reports.php?export=excel' target='_blank'>Test Parent Excel Export</a></p>";

echo "<p><strong>Note:</strong> You need to be logged in as admin/parent for these links to work properly.</p>";
echo "<p>After clicking the links, check if the downloaded files contain actual data (not just headers).</p>";
?>
