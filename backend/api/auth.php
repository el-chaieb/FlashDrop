<?php
require_once __DIR__.'/../middleware/cors.php';
require_once __DIR__.'/../config/db.php';
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function makeToken($db, $uid) {
    $db->exec("CREATE TABLE IF NOT EXISTS auth_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token VARCHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)");
    $token = bin2hex(random_bytes(32));
    $exp   = date('Y-m-d H:i:s', strtotime('+30 days'));
    $db->prepare('DELETE FROM auth_tokens WHERE user_id=?')->execute([$uid]);
    $db->prepare('INSERT INTO auth_tokens (user_id,token,expires_at) VALUES(?,?,?)')->execute([$uid,$token,$exp]);
    return $token;
}

if ($method === 'POST' && $action === 'register') {
    $b = getBody();
    $name = trim($b['name'] ?? ''); $email = trim($b['email'] ?? ''); $pass = trim($b['password'] ?? '');
    $phone = trim($b['phone'] ?? ''); $addr = trim($b['address'] ?? '');
    if (!$name || !$email || !$pass) respondError('Name, email and password required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respondError('Invalid email format.');
    if (strlen($pass) < 6) respondError('Password must be at least 6 characters.');
    $db = getDB();
    $s = $db->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$email]);
    if ($s->fetch()) respondError('This email is already registered.', 409);
    $db->prepare('INSERT INTO users (name,email,password,phone,address) VALUES(?,?,?,?,?)')->execute([$name,$email,password_hash($pass,PASSWORD_BCRYPT),$phone,$addr]);
    respond(['message' => 'Account created! You can now log in.'], 201);
}

if ($method === 'POST' && $action === 'login') {
    $b = getBody();
    $email = trim($b['email'] ?? ''); $pass = trim($b['password'] ?? '');
    if (!$email || !$pass) respondError('Email and password required.');
    $db = getDB();
    $s = $db->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]); $user = $s->fetch();
    if (!$user || !password_verify($pass, $user['password'])) respondError('Invalid email or password.', 401);
    $token = makeToken($db, $user['id']);
    unset($user['password']);
    respond(['message' => 'Logged in!', 'user' => $user, 'token' => $token]);
}

if ($method === 'POST' && $action === 'logout') {
    $token = getToken();
    if ($token) { $db = getDB(); $db->prepare('DELETE FROM auth_tokens WHERE token=?')->execute([$token]); }
    respond(['message' => 'Logged out.']);
}

if ($method === 'GET' && $action === 'me') {
    $u = requireAuth(); $db = getDB();
    $s = $db->prepare('SELECT id,name,email,phone,address,role,points,available,created_at FROM users WHERE id=?');
    $s->execute([$u['id']]); $user = $s->fetch();
    if (!$user) respondError('Not found.', 404);
    respond($user);
}

if ($method === 'PUT' && $action === 'update') {
    $u = requireAuth(); $b = getBody();
    $name = trim($b['name'] ?? ''); $phone = trim($b['phone'] ?? ''); $addr = trim($b['address'] ?? '');
    if (!$name) respondError('Name required.');
    getDB()->prepare('UPDATE users SET name=?,phone=?,address=? WHERE id=?')->execute([$name,$phone,$addr,$u['id']]);
    respond(['message' => 'Profile updated.']);
}

respondError('Unknown action.', 404);
