<?php
/**
 * Database Connection Configuration (PDO)
 * Update credentials below if your MySQL setup differs from XAMPP defaults.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'reclaim_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error - ReClaim</title>';
    echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f0f7ff;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;}';
    echo '.box{background:#fff;border:1px solid #dbeafe;border-radius:16px;padding:32px;max-width:520px;box-shadow:0 10px 30px rgba(15,23,42,0.08);}';
    echo 'h1{margin:0 0 12px;font-size:22px;color:#1e3a8a;}p{line-height:1.6;color:#475569;margin:8px 0;}code{background:#eff6ff;padding:2px 6px;border-radius:6px;color:#1d4ed8;}</style></head><body>';
    echo '<div class="box"><h1>Database Connection Required</h1>';
    echo '<p>ReClaim could not connect to the MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>';
    echo '<p><strong>Quick Fix for XAMPP:</strong></p>';
    echo '<p>1. Start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.<br>';
    echo '2. Open <code>http://localhost/phpmyadmin</code> and import <code>database.sql</code>.</p>';
    echo '</div></body></html>';
    exit;
}

// Seed initial demo admin, student accounts, and sample campus items if database is fresh.
require_once __DIR__ . '/../includes/seed.php';
seedInitialDataIfEmpty($pdo);
