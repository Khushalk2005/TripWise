<?php
// config/db.php
// Centralized DB connection helper.
// Update credentials for your XAMPP setup.

declare(strict_types=1);

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'tripwise_db';

try {
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo "Database connection failed. " . htmlspecialchars($e->getMessage());
    exit;
}

// Optional: dummy seed handled in pages/dashboard.php on first run.
?>

