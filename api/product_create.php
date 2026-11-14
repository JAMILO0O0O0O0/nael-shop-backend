<?php
// api/product_create.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_error('Method not allowed', 405);

$headers = getallheaders();
$token = $headers['X-Admin-Token'] ?? ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '');
if (!admin_token_valid($token)) json_error('Unauthorized', 401);

$body = read_json_body();

$name        = trim($body['name'] ?? '');
$categoryId  = trim($body['category'] ?? '');
$price       = isset($body['price']) ? (float)$body['price'] : null;
$stock       = isset($body['stock']) ? (int)$body['stock'] : null;
$properties  = $body['properties'] ?? [];
$description = trim($body['description'] ?? '');
$imageUrl    = trim($body['imageUrl'] ?? '');
$colors      = $body['colors'] ?? ['#0f172a'];

if ($name === '' || $categoryId === '' || $price === null || $stock === null) {
    json_error('name, category, price and stock are required');
}
if (!is_array($properties)) $properties = [];
if (!is_array($colors)) $colors = [];

$id = 'p' . time() . bin2hex(random_bytes(3));
$now = date('Y-m-d H:i:s');

$pdo = db();
$stmt = $pdo->prepare(
    'INSERT INTO products
     (id, name, category_id, price, stock, properties, description, image_url, icon, colors, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $id,
    $name,
    $categoryId,
    $price,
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
    if (count($parts) !== 3) return false;
    [$username, $expires, $sig] = $parts;
    if ((int)$expires < time()) return false;
    $expected = hash_hmac('sha256', $username . '|' . $expires, 'MAAZ_SECRET_CHANGE_ME');
    return hash_equals($expected, $sig);
}