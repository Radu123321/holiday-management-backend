<?php

echo "Testing MySQL connection...\n";

try {
    $pdo = new PDO('mysql:host=localhost;port=3306', 'root', '');
    echo "MySQL is running.\n\n";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'holiday_management'");
    $dbExists = $stmt->fetch();
    
    if ($dbExists) {
        echo "Database 'holiday_management' exists.\n";
    } else {
        echo "Database 'holiday_management' does not exist.\n";
        echo "Please create it with: CREATE DATABASE holiday_management;\n";
        echo "Then import the schema: mysql -u root -p holiday_management < database_schema.sql\n";
    }
    
} catch (PDOException $e) {
    echo "MySQL connection failed: " . $e->getMessage() . "\n";
    echo "\nPlease make sure:\n";
    echo "1. XAMPP Control Panel is running\n";
    echo "2. MySQL/MariaDB is started (green light)\n";
}

