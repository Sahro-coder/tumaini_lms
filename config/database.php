<?php
/**
 * Database Connection (PDO)
 * Provides a shared, prepared-statement-safe MySQL connection.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns a singleton PDO instance connected to the MySQL database.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (APP_DEBUG) {
            http_response_code(500);
            die('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        die('A database error occurred. Please check XAMPP MySQL service and config/config.php.');
    }

    return $pdo;
}
