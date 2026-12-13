<?php
// api/product_create.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

const TOKEN_SECRET = 'MAAZ_SECRET_CHANGE_ME'; // <-- MOVED TO TOP

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_error('Method not allowed', 405);

$token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
if (!admin_token_valid($token)) json_error('Unauthorized', 401);

$body = read_json_body();

$name        = trim($body['name'] ?? '');
$categoryId  = trim($body['category'] ?? '');
$price       = isset($body['price']) ? (float)$body['price'] : null;
$sypPrice    = isset($body['sypPrice']) ? (float)$body['sypPrice'] : null;
$stock       = isset($body['stock']) ? (int)$body['stock'] : null;
$properties  = $body['properties'] ?? [];
$description = trim($body['description'] ?? '');
$imageUrl    = trim($body['imageUrl'] ?? '');
$colors      = $body['colors'] ?? ['#0f172a'];

if ($name === '' || $categoryId === '' || $price === null || $sypPrice === null || $stock === null) {
    json_error('name, category, price, sypPrice and stock are required');
}
if (!is_array($properties)) $properties = [];
if (!is_array($colors)) $colors = [];

$id = 'p' . time() . bin2hex(random_bytes(3));
$now = date('Y-m-d H:i:s');

$pdo = db();
$stmt = $pdo->prepare(
    'INSERT INTO products
     (id, name, category_id, price, syp_price, stock, properties, description, image_url, icon, colors, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $id,
    $name,
    $categoryId,
    $price,
    $sypPrice,
    $stock,
    implode(',', array_map('trim', $properties)),
    $description,
    $imageUrl,
    'fa-box',
    implode(',', array_map('trim', $colors)),
    $now
]);

json_out([
    'id' => $id,
    'name' => $name,
    'category' => $categoryId,
    'price' => $price,
    'sypPrice' => $sypPrice,
    'stock' => $stock,
    'properties' => $properties,
    'description' => $description,
    'image' => $imageUrl,
    'icon' => 'fa-box',
    'colors' => $colors,
    'date' => $now
], 201);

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