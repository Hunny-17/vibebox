<?php

// ========================================
// Database - Singleton Pattern
// Chi tao 1 ket noi PDO duy nhat trong toan bo ung dung
// Su dung MySQL + PDO + charset utf8mb4
// ========================================

class Database
{
    private static ?PDO $instance = null;

    // Lay instance duy nhat (Singleton)
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            require __DIR__ . '/../config/config.php';

            // Chuoi ket noi MySQL
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Bao loi thanh Exception
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Tra ve mang ket hop
                    PDO::ATTR_EMULATE_PREPARES   => false,                  // Prepared statement that
                ]);
            } catch (PDOException $e) {
                ErrorHandler::log('DATABASE', 'Connection failed: ' . $e->getMessage());
                http_response_code(500);
                echo '<h1>Database Connection Error</h1><p>Please try again later.</p>';
                exit;
            }
        }

        return self::$instance;
    }
}
