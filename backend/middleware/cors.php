<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token, Authorization');
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
function respondError($msg, $code = 400) { respond(['error' => $msg], $code); }

function getBody() {
    $raw = file_get_contents('php://input');
    if (!$raw || trim($raw) === '') return [];
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

function getToken() {
    // Try multiple ways to get the token
    if (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) return trim($_SERVER['HTTP_X_AUTH_TOKEN']);
    if (!empty($_GET['token'])) return trim($_GET['token']);
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        foreach ($_SERVER as $k => $v) {
            if (substr($k, 0, 5) === 'HTTP_') {
                $key = str_replace('_', '-', strtolower(substr($k, 5)));
                $headers[$key] = $v;
            }
        }
    }
    foreach ($headers as $k => $v) {
        if (strtolower($k) === 'x-auth-token') return trim($v);
    }
    return null;
}

function getCurrentUser() {
    $token = getToken();
    if (!$token) return null;
    require_once __DIR__ . '/../config/db.php';
    $db = getDB();
    try {
        // Make sure auth_tokens table exists
        $db->exec("CREATE TABLE IF NOT EXISTS auth_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        $s = $db->prepare('SELECT u.* FROM users u JOIN auth_tokens t ON t.user_id=u.id WHERE t.token=? AND t.expires_at>NOW() LIMIT 1');
        $s->execute([$token]);
        return $s->fetch() ?: null;
    } catch(Exception $e) {
        return null;
    }
}

function requireAuth() {
    $u = getCurrentUser();
    if (!$u) respondError('Unauthorized. Please log in.', 401);
    return $u;
}
function requireAdmin() {
    $u = requireAuth();
    if ($u['role'] !== 'admin') respondError('Admin access required.', 403);
    return $u;
}
function requireDriver() {
    $u = requireAuth();
    if (!in_array($u['role'], ['driver','admin'])) respondError('Driver access required.', 403);
    return $u;
}
