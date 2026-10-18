<?php
// ─────────────────────────────────────────────────────────────
// Database configuration TEMPLATE
//
// 1. Copy this file and name the copy:  db.php  (same folder)
// 2. Put your own MySQL settings in db.php
//
// db.php is listed in .gitignore, so your real password
// never gets uploaded to GitHub. Only this example file is shared.
// ─────────────────────────────────────────────────────────────

// Defaults below match a fresh XAMPP install (user "root", empty password).
define('DB_HOST', 'localhost');
define('DB_NAME', 'flashdrop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            // Don't leak internal details (host, user...) to the browser.
            echo json_encode(['error' => 'Database connection failed. Check backend/config/db.php']);
            exit;
        }
    }
    return $pdo;
}
