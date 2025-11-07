<?php

namespace App\Database;

use PDO;
use PDOException;

/**
 * Database Connection Class
 * Manages the database connection using PDO
 */
class Connection
{
    private static ?PDO $instance = null;

    /**
     * Get database connection instance (Singleton pattern)
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            // Database configuration
            $host = 'localhost';
            $port = '3306';
            $dbname = 'holiday_management';
            $username = 'root';
            $password = ''; // Change this to your MySQL password

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

            try {
                self::$instance = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                die("Connection failed: " . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
