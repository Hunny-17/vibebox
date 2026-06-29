<?php

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            require __DIR__ . '/../config/config.php';

            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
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
