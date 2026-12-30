<?php
/**
 * Reusable MySQL connection (PDO + prepared statements).
 * XAMPP defaults: user root, empty password.
 */
$host = 'localhost';
$dbname = 'agrilink_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Start MySQL in XAMPP and import database/agrilink_db.sql.');
}
