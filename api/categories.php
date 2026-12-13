<?php
/**
*! This block is used for diagonsic error from php file
*! This will generate files ()"debug.log", "fatal.log") that print errors 
    *! to easy detect them and fix them .
// --- TEMP DIAGNOSTIC BLOCK ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log all errors (including fatal) to a file
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        file_put_contents(__DIR__ . '/fatal.log',
            date('Y-m-d H:i:s') . " FATAL: {$err['message']} in {$err['file']}:{$err['line']}\n",
            FILE_APPEND);
    }
});

set_error_handler(function ($no, $str, $file, $line) {
    file_put_contents(__DIR__ . '/error.log',
        date('Y-m-d H:i:s') . " ERROR[$no]: $str in $file:$line\n",
        FILE_APPEND);
    return false;
});

file_put_contents(__DIR__ . '/debug.log',
    date('Y-m-d H:i:s') . ' POST body: ' . file_get_contents('php://input') . PHP_EOL,
    FILE_APPEND);
// --- END DIAGNOSTIC BLOCK ---
*/

// api/categories.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

const TOKEN_SECRET = 'MAAZ_SECRET_CHANGE_ME'; // <-- Moved here

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();

if ($method === 'GET') {
    $rows = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
    json_out($rows);
}

if ($method === 'POST') {
    // simple admin check via shared token stored in admin_users? We'll use login token.
    // For creation we require the admin token obtained from /api/auth.php.
    
    //$headers = getallheaders();
    //$token = $headers['X-Admin-Token'] ?? ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '');
    $token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    if (!admin_token_valid($token)) json_error('Unauthorized', 401);

    $body = read_json_body();
    $name = trim($body['name'] ?? '');
    if ($name === '') json_error('Category name is required');

    $id = 'cat-' . bin2hex(random_bytes(6));

    $stmt = $pdo->prepare('INSERT INTO categories (id, name) VALUES (?, ?)');
    $stmt->execute([$id, $name]);

    json_out(['id' => $id, 'name' => $name], 201);
}

if ($method === 'DELETE') {
    //$headers = getallheaders();
    //$token = $headers['X-Admin-Token'] ?? ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '');
    $token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    if (!admin_token_valid($token)) json_error('Unauthorized', 401);

    $body = read_json_body();
    $id = trim($body['id'] ?? '');
    $moveTo = trim($body['move_to'] ?? '');

    if ($id === '') json_error('Category id is required');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() === 0) json_error('Category not found', 404);

    if ($moveTo !== '') {
        if ($moveTo === $id) json_error('Cannot move products to the same category');
        $chk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $chk->execute([$moveTo]);
        if ((int)$chk->fetchColumn() === 0) json_error('Destination category not found', 404);

        $upd = $pdo->prepare('UPDATE products SET category_id = ? WHERE category_id = ?');
        $upd->execute([$moveTo, $id]);
    } else {
        $del = $pdo->prepare('DELETE FROM products WHERE category_id = ?');
        $del->execute([$id]);
    }

    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$id]);

    json_out(['deleted' => true, 'id' => $id, 'moved_to' => $moveTo ?: null]);
}

json_error('Method not allowed', 405);

// --- helper ---
function admin_token_valid(string $token): bool {
    if ($token === '') return false;
    $decoded = base64_decode($token, true);
    if ($decoded === false) return false;
    $parts = explode('|', $decoded);
    if (count($parts) !== 4) return false;

    [$username, $expires, $tokenVersion, $sig] = $parts;
    if ((int)$expires < time()) return false;

    $expected = hash_hmac('sha256', $username . '|' . $expires . '|' . $tokenVersion, TOKEN_SECRET);
    if (!hash_equals($expected, $sig)) return false;

    // Check token_version still matches the DB (so password reset revokes old tokens)
    $pdo = db();
    $stmt = $pdo->prepare('SELECT token_version FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $dbVersion = $stmt->fetchColumn();
    if ($dbVersion === false) return false;
    return (int)$dbVersion === (int)$tokenVersion;
}