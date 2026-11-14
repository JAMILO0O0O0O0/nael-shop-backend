<?php
// api/categories.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();

if ($method === 'GET') {
    $rows = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
    json_out($rows);
}

if ($method === 'POST') {
    // simple admin check via shared token stored in admin_users? We'll use login token.
    // For creation we require the admin token obtained from /api/auth.php.
    $headers = getallheaders();
    $token = $headers['X-Admin-Token'] ?? ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '');
    if (!admin_token_valid($token)) json_error('Unauthorized', 401);

    $body = read_json_body();
    $name = trim($body['name'] ?? '');
    if ($name === '') json_error('Category name is required');

    $id = 'cat-' . bin2hex(random_bytes(6));

    $stmt = $pdo->prepare('INSERT INTO categories (id, name) VALUES (?, ?)');
    $stmt->execute([$id, $name]);

    json_out(['id' => $id, 'name' => $name], 201);
}

json_error('Method not allowed', 405);

// --- helper ---
function admin_token_valid(string $token): bool {
    if ($token === '') return false;
    // Token format: base64(username|expires|hmac)
    $decoded = base64_decode($token, true);
    if ($decoded === false) return false;
    $parts = explode('|', $decoded);
    if (count($parts) !== 3) return false;
    [$username, $expires, $sig] = $parts;
    if ((int)$expires < time()) return false;
    $expected = hash_hmac('sha256', $username . '|' . $expires, 'MAAZ_SECRET_CHANGE_ME');
    return hash_equals($expected, $sig);
}