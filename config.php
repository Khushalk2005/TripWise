<?php
/**
 * TripWise Configuration File
 * Contains database settings, base URL, and global constants
 */

// Database configuration - UPDATE THESE for your setup
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Change to your MySQL username
define('DB_PASS', '');          // Change to your MySQL password
define('DB_NAME', 'tripwise');

// Auto-detect base URL for correct asset paths
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$basePath = $scriptDir === '/' || $scriptDir === '\\' ? '' : $scriptDir;
// If we're in includes/ or subfolder, go up to root
$basePath = preg_replace('#/[^/]+$#', '', $basePath);
if ($basePath === '' || $basePath === '/') $basePath = '';
define('BASE_URL', $protocol . '://' . $host . $basePath);

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("<div style='padding:40px;text-align:center;font-family:sans-serif;'>
        <h2 style='color:#e53e3e;'>Database Connection Failed</h2>
        <p>Please check your config.php settings and make sure MySQL is running.</p>
        <p style='color:#666;'>Error: " . $e->getMessage() . "</p>
    </div>");
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Google Maps API Key - Get free key from https://developers.google.com/maps
// Leave empty to show a placeholder map
define('GOOGLE_MAPS_API_KEY', '');

// App info
define('APP_NAME', 'TripWise');
define('APP_VERSION', '1.0');
