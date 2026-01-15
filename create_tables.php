<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Read and execute the working hours table creation SQL
    $sql = file_get_contents(__DIR__ . '/sql/create_working_hours_table.sql');
    $db->exec($sql);
    
    // Also create the hospital staff table while we're at it
    $sql = file_get_contents(__DIR__ . '/sql/create_hospital_staff_table.sql');
    $db->exec($sql);
    
    echo "Tables created successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
