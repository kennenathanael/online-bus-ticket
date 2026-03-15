<?php
// ============================================================
// Database Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // your XAMPP MySQL username
define('DB_PASS', '');              // your XAMPP MySQL password (blank by default)
define('DB_NAME', 'bus_ticketing');

// Auto-detect site URL - works regardless of folder name
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script   = $_SERVER['SCRIPT_NAME'] ?? '';
// Walk up from current file to project root (2 levels up from php/config/)
$root = dirname(dirname(dirname($script)));
define('SITE_URL', rtrim($protocol . '://' . $host . $root, '/'));
define('SITE_NAME', 'BusGo Tickets');
define('CURRENCY', 'XAF');
define('CURRENCY_SYMBOL', 'FCFA');

// Ticket settings
define('TICKET_PATH', __DIR__ . '/../../uploads/tickets/');
define('QR_API', 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=');

// Email settings (update with your SMTP details)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'noreply@busgo.com');
define('SMTP_FROM_NAME', 'BusGo Tickets');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
