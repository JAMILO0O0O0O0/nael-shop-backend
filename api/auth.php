<?php
// api/auth.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_error('Method not allowed', 405);

$body = read_json_body();
$username = trim($body['username'] ?? '');
$password = (string)($body['password'] ?? '');

if ($username === '' || $password === '') json_error('username and password required');

$pdo = db();
$stmt = $pdo->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$row = $stmt->fetch();

if (!$row || !password_verify($password, $row['password_hash'])) {
    json_error('Invalid credentials', 401);
}

$expires = time() + 60 * 60 * 8; // 8 hours
$sig = hash_hmac('sha256', $row['username'] . '|' . $expires, 'MAAZ_SECRET_CHANGE_ME');
$token = base64_encode($row['username'] . '|' . $expires . '|' . $sig);

json_out([
    'token' => $token,
    'user'  => ['id' => (int)$row['id'], 'username' => $row['username']],
    'expires_at' => $expires
]);